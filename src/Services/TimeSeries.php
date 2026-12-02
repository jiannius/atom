<?php

namespace Jiannius\Atom\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Carbon\CarbonTimeZone;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;

/**
 * The work behind the `timeSeries()` builder macro: one bucket per day, week, month or year in the viewer's timezone, every bucket present.
 *
 * **The bucket key is worked out in SQL, in the target timezone, from a fixed offset.** The column is read as a naive date-time stored in
 * `config('app.timezone')` (what Laravel's `timestamps()` and `dateTime()` write). The difference between that zone and `$tz`, taken at the
 * start of the range, is applied inside the query: `CONVERT_TZ()` with numeric offsets on MySQL and MariaDB (no timezone tables needed), a
 * `strftime()` minutes modifier on SQLite, an interval on PostgreSQL. A zone with daylight saving is therefore held at the offset it has on
 * the first day of the range for the whole range, in the query and in the buckets alike, so the two always agree and a bucket never splits;
 * a range that crosses a clock change is an hour out after it. Malaysia has none. Another driver throws.
 *
 * A `DATE` column carries no time of day, so it is not shifted sensibly: pass it a `$tz` equal to the app's, or use a date-time column.
 * A PostgreSQL `timestamptz` column is cast to `timestamp` in the session zone first.
 */
class TimeSeries
{
    public const INTERVALS = ['day', 'week', 'month', 'year'];

    public const AGGREGATES = ['count', 'sum', 'avg', 'min', 'max'];

    /** More buckets than this is a range or an interval that is not meant (a day series over fifteen years). */
    public const MAX_BUCKETS = 5000;

    /**
     * Run the series on a copy of the query: its own selects and ordering are replaced, its wheres (kept as one group, so an `orWhere`
     * cannot escape the date range), joins and scopes are kept. A query that already groups, filters groups, limits, pages, is distinct or
     * unions would give wrong totals, so it throws.
     *
     * @param  QueryBuilder|EloquentBuilder  $query
     * @param  string|array{0: string, 1?: string}  $aggregate
     * @return Collection<int, array{period: string, label: string, value: int|float}>
     */
    public static function run($query, string $column, mixed $from, mixed $to, ?string $interval = null, string|array $aggregate = 'count', ?string $tz = null): Collection
    {
        [$function, $aggregateColumn] = self::aggregate($aggregate);

        if ($interval !== null && ! in_array($interval, self::INTERVALS, true)) {
            throw new InvalidArgumentException('timeSeries() interval must be one of: '.implode(', ', self::INTERVALS).'.');
        }

        $range = self::range($from, $to, $tz ?? Carbon::getLocalTimezone());
        $interval ??= self::interval($range['from'], $range['end']);
        $buckets = self::buckets($range, $interval);

        // an Eloquent builder applies its global scopes here; either way `cloneWithout()` below works on a copy
        $base = $query instanceof EloquentBuilder ? $query->toBase() : $query;
        self::refuseShapedQuery($base);

        $driver = $base->getConnection()->getDriverName();
        $grammar = $base->getGrammar();

        $storage = (string) config('app.timezone');
        $storageOffset = $range['from']->setTimezone($storage)->utcOffset();
        $bucket = self::bucketSql($driver, $grammar->wrap(self::identifier($column)), $interval, $storageOffset, $range['offset']);

        // the caller's wheres become one group, so `a OR b` cannot turn into `a OR (b AND range)`
        $query = $base->cloneWithout(['columns', 'orders', 'wheres'])->cloneWithoutBindings(['select', 'order', 'where']);
        $query->addNestedWhereQuery($base);

        $rows = $query
            ->selectRaw($bucket.' as '.$grammar->wrap('atom_bucket').', '.self::aggregateSql($grammar, $function, $aggregateColumn).' as '.$grammar->wrap('atom_value'))
            ->where($column, '>=', self::bound($range['from'], $storage))
            ->where($column, $range['wholeDay'] ? '<' : '<=', self::bound($range['end'], $storage))
            ->groupByRaw($grammar->wrap('atom_bucket'))
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->atom_bucket => is_numeric($row->atom_value) ? $row->atom_value + 0 : 0]);

        return collect($buckets)->map(fn (array $bucket) => $bucket + ['value' => $rows->get($bucket['period'], 0)])->values();
    }

    /**
     * A query that already groups, limits or unions cannot be bucketed by adding a group: several rows would share a bucket, or the
     * limit would cut the series.
     */
    protected static function refuseShapedQuery($base): void
    {
        $present = collect([
            'groupBy' => ! empty($base->groups),
            'having' => ! empty($base->havings),
            'limit' => $base->limit !== null,
            'offset' => $base->offset !== null,
            'distinct' => (bool) $base->distinct,
            'union' => ! empty($base->unions),
        ])->filter()->keys();

        if ($present->isNotEmpty()) {
            throw new InvalidArgumentException('timeSeries() cannot run on a query with '.$present->implode(', ').': it would give wrong totals. Build the series on a plain query.');
        }
    }

    /**
     * A date-time as the text the column holds: in the storage zone, with the fraction only when there is one (a `.000000` would sort
     * after the same second stored without it, on a database that compares text).
     */
    protected static function bound(CarbonImmutable $instant, string $storage): string
    {
        $instant = $instant->setTimezone($storage);

        return $instant->format($instant->micro === 0 ? 'Y-m-d H:i:s' : 'Y-m-d H:i:s.u');
    }

    /**
     * The function and its column: `count`, or `['sum', 'total']`.
     *
     * @return array{0: string, 1: ?string}
     */
    protected static function aggregate(string|array $aggregate): array
    {
        $function = strtolower((string) (is_array($aggregate) ? ($aggregate[0] ?? '') : $aggregate));
        $column = is_array($aggregate) ? ($aggregate[1] ?? null) : null;

        if (! in_array($function, self::AGGREGATES, true)) {
            throw new InvalidArgumentException('timeSeries() aggregate must be one of: '.implode(', ', self::AGGREGATES).'.');
        }

        if ($function !== 'count' && $column === null) {
            throw new InvalidArgumentException("timeSeries() aggregate '{$function}' needs a column: ['{$function}', 'column'].");
        }

        return [$function, $column === null ? null : self::identifier($column)];
    }

    /**
     * A column as `col` or `table.col`, so it can be wrapped and never carries SQL.
     */
    protected static function identifier(string $column): string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/D', $column)) {
            throw new InvalidArgumentException("timeSeries() column '{$column}' is not a column name.");
        }

        return $column;
    }

    protected static function aggregateSql($grammar, string $function, ?string $column): string
    {
        return $function === 'count' ? 'count(*)' : $function.'('.$grammar->wrap($column).')';
    }

    /**
     * The two ends as instants in the fixed offset `$tz` has at the start of the range. A bare `Y-m-d` is a whole day: the start is its
     * midnight and the end is the midnight after the last day, exclusive. Anything else is an instant (a string with no zone is read in `$tz`).
     *
     * @return array{from: CarbonImmutable, end: CarbonImmutable, wholeDay: bool, offset: int}
     */
    protected static function range(mixed $from, mixed $to, string $tz): array
    {
        try {
            $zone = new CarbonTimeZone($tz);
            $offset = (int) round(self::instant($from, $zone)->utcOffset());
            $fixed = CarbonTimeZone::createFromMinuteOffset($offset);

            $start = self::instant($from, $fixed);
            $end = self::instant($to, $fixed);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('timeSeries() could not read its range or timezone: '.$e->getMessage(), 0, $e);
        }

        $wholeDay = self::isDate($to);

        if ($wholeDay) {
            $end = $end->startOfDay()->addDay();
        }

        // a whole-day end is already the midnight after its day, so a start at that midnight is a range that ends the day before
        if ($wholeDay ? $end->lte($start) : $end->lt($start)) {
            throw new InvalidArgumentException('timeSeries() range ends before it starts.');
        }

        return ['from' => $start, 'end' => $end, 'wholeDay' => $wholeDay, 'offset' => $offset];
    }

    protected static function instant(mixed $value, CarbonTimeZone $zone): CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->setTimezone($zone);
        }

        $value = trim((string) $value);

        return self::isDate($value) ? CarbonImmutable::parse($value, $zone)->startOfDay() : CarbonImmutable::parse($value, $zone)->setTimezone($zone);
    }

    protected static function isDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\s*\d{4}-\d{2}-\d{2}\s*$/D', $value) === 1;
    }

    /**
     * Day up to 31 days, week up to 13 weeks, month up to two years, year beyond.
     */
    protected static function interval(CarbonImmutable $from, CarbonImmutable $end): string
    {
        $days = abs($from->diffInDays($end));

        return match (true) {
            $days <= 31 => 'day',
            $days <= 91 => 'week',
            $days <= 731 => 'month',
            default => 'year',
        };
    }

    /**
     * Every bucket from the one holding the start to the one holding the end, in order.
     *
     * @return list<array{period: string, label: string}>
     */
    protected static function buckets(array $range, string $interval): array
    {
        $start = match ($interval) {
            'day' => $range['from']->startOfDay(),
            'week' => $range['from']->startOfWeek(CarbonInterface::MONDAY),
            'month' => $range['from']->startOfMonth(),
            'year' => $range['from']->startOfYear(),
        };

        $period = CarbonPeriod::create($start, "1 {$interval}", $range['end'], $range['wholeDay'] ? CarbonPeriod::EXCLUDE_END_DATE : 0);

        $buckets = [];

        foreach ($period as $date) {
            if (count($buckets) >= self::MAX_BUCKETS) {
                throw new InvalidArgumentException('timeSeries() would make more than '.self::MAX_BUCKETS.' buckets: use a longer interval or a shorter range.');
            }

            $buckets[] = [
                'period' => $date->format(match ($interval) {
                    'month' => 'Y-m',
                    'year' => 'Y',
                    default => 'Y-m-d',
                }),
                'label' => $date->translatedFormat(match ($interval) {
                    'month' => 'M Y',
                    'year' => 'Y',
                    default => 'j M',
                }),
            ];
        }

        return $buckets;
    }

    /**
     * The SQL that turns a stored date-time into the bucket key, in the target offset. The keys are `Y-m-d` (a day, or the Monday of a
     * week), `Y-m` and `Y`.
     *
     * @param  string  $column  the wrapped column
     * @param  int  $storageOffset  minutes east of UTC of the zone the column is stored in
     * @param  int  $targetOffset  minutes east of UTC of the zone the buckets are in
     */
    public static function bucketSql(string $driver, string $column, string $interval, int $storageOffset, int $targetOffset): string
    {
        $delta = $targetOffset - $storageOffset;

        return match ($driver) {
            'mysql', 'mariadb' => (function () use ($column, $interval, $storageOffset, $targetOffset, $delta) {
                $local = $delta === 0 ? $column : "CONVERT_TZ({$column}, '".self::offset($storageOffset)."', '".self::offset($targetOffset)."')";

                return match ($interval) {
                    'day' => "DATE_FORMAT({$local}, '%Y-%m-%d')",
                    'week' => "DATE_FORMAT(DATE_SUB({$local}, INTERVAL WEEKDAY({$local}) DAY), '%Y-%m-%d')",
                    'month' => "DATE_FORMAT({$local}, '%Y-%m')",
                    'year' => "DATE_FORMAT({$local}, '%Y')",
                };
            })(),
            'sqlite' => (function () use ($column, $interval, $delta) {
                $shift = $delta === 0 ? '' : ', \''.sprintf('%+d', $delta).' minutes\'';

                return match ($interval) {
                    'day' => "strftime('%Y-%m-%d', {$column}{$shift})",
                    'week' => "strftime('%Y-%m-%d', {$column}{$shift}, '-6 days', 'weekday 1')",
                    'month' => "strftime('%Y-%m', {$column}{$shift})",
                    'year' => "strftime('%Y', {$column}{$shift})",
                };
            })(),
            'pgsql' => (function () use ($column, $interval, $delta) {
                $local = $delta === 0 ? "{$column}::timestamp" : "({$column}::timestamp + interval '".sprintf('%d', $delta)." minutes')";

                return match ($interval) {
                    'day' => "to_char({$local}, 'YYYY-MM-DD')",
                    'week' => "to_char(date_trunc('week', {$local}), 'YYYY-MM-DD')",
                    'month' => "to_char({$local}, 'YYYY-MM')",
                    'year' => "to_char({$local}, 'YYYY')",
                };
            })(),
            default => throw new InvalidArgumentException("timeSeries() does not support the '{$driver}' database driver (mysql, mariadb, pgsql and sqlite only)."),
        };
    }

    /**
     * Minutes east of UTC as `+08:00`.
     */
    protected static function offset(int $minutes): string
    {
        return sprintf('%s%02d:%02d', $minutes < 0 ? '-' : '+', intdiv(abs($minutes), 60), abs($minutes) % 60);
    }
}
