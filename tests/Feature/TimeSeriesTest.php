<?php

use Carbon\CarbonImmutable;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jiannius\Atom\Services\TimeSeries;

/**
 * `timeSeries()` replaces `breakdown()` (#309): one bucket per day, week, month or year in the viewer's timezone, every bucket present.
 * Rows are stored in UTC, as Laravel writes them; the viewer is Malaysia (UTC+8, no daylight saving) unless a test says otherwise.
 */
class TimeSeriesEvent extends Model
{
    protected $table = 'ts_events';

    protected $guarded = [];

    public $timestamps = false;
}

/** Insert rows `[utc time, amount]` into the table. */
function seriesRows(array $rows): void
{
    DB::table('ts_events')->insert(collect($rows)->map(fn ($row) => ['at' => $row[0], 'amount' => $row[1] ?? 1])->all());
}

/** The series as `period => value`. */
function seriesValues($series): array
{
    return $series->pluck('value', 'period')->all();
}

beforeEach(function () {
    config()->set('app.timezone', 'UTC');
    Auth::setUser(new GenericUser(['id' => 1, 'timezone' => 'Asia/Kuala_Lumpur']));

    Schema::create('ts_events', function ($table) {
        $table->id();
        $table->dateTime('at');
        $table->integer('amount')->default(1);
        $table->string('kind')->nullable();
    });
});

afterEach(fn () => Auth::forgetUser());

describe('the viewer\'s day', function () {
    it('puts a row at 23:30 UTC on the next local day', function () {
        seriesRows([['2026-10-26 23:30:00'], ['2026-10-26 15:59:59'], ['2026-10-26 16:00:00']]);

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-28');

        expect($series->all())->toBe([
            ['period' => '2026-10-26', 'label' => '26 Oct', 'value' => 1], // 15:59:59 UTC is 23:59:59 in Kuala Lumpur
            ['period' => '2026-10-27', 'label' => '27 Oct', 'value' => 2], // 16:00:00 and 23:30:00 UTC are 00:00 and 07:30 on the 27th
            ['period' => '2026-10-28', 'label' => '28 Oct', 'value' => 0],
        ]);
    });

    it('reads the range as whole days in that zone, first and last day included', function () {
        seriesRows([['2026-10-25 15:59:59'], ['2026-10-25 16:00:00'], ['2026-10-26 15:59:59'], ['2026-10-26 16:00:00']]);

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-26')))->toBe(['2026-10-26' => 2]);
    });

    it('defaults to the viewer\'s zone, and takes another one as the last argument', function () {
        seriesRows([['2026-10-26 23:30:00']]);

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-27')))->toBe(['2026-10-26' => 0, '2026-10-27' => 1]);

        Auth::forgetUser();
        config()->set('atom.timezone', 'UTC');

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-27')))->toBe(['2026-10-26' => 1, '2026-10-27' => 0])
            ->and(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-27', 'day', 'count', 'Asia/Kuala_Lumpur')))->toBe(['2026-10-26' => 0, '2026-10-27' => 1]);
    });

    it('reads a zone behind UTC, and a database stored in another zone', function () {
        seriesRows([['2026-10-27 03:00:00']]); // 23:00 on the 26th in New York (EDT, UTC-4, until 1 Nov)

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-27', 'day', 'count', 'America/New_York')))->toBe(['2026-10-26' => 1, '2026-10-27' => 0]);

        // the same text, written by an app whose zone is Kuala Lumpur: 03:00 there is 19:00 UTC the day before
        config()->set('app.timezone', 'Asia/Kuala_Lumpur');

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-10-26', '2026-10-27', 'day', 'count', 'UTC')))->toBe(['2026-10-26' => 1, '2026-10-27' => 0]);
    });

    it('keeps the fraction of an instant end', function () {
        Schema::create('ts_micro_events', function ($table) {
            $table->id();
            $table->dateTime('at', 6);
        });

        DB::table('ts_micro_events')->insert([
            ['at' => '2026-10-26 15:59:59.500000'], // 23:59:59.5 in Kuala Lumpur
            ['at' => '2026-10-26 15:59:59.900000'], // SQLite rounds to the millisecond, so not .999999
            ['at' => '2026-10-26 16:00:00.000000'], // the next day
        ]);

        $end = CarbonImmutable::parse('2026-10-26 23:59:59.999999', 'Asia/Kuala_Lumpur'); // what now()->endOfDay() is
        $half = CarbonImmutable::parse('2026-10-26 23:59:59.500000', 'Asia/Kuala_Lumpur');

        expect(seriesValues(DB::table('ts_micro_events')->timeSeries('at', '2026-10-26', $end, 'day')))->toBe(['2026-10-26' => 2])
            ->and(seriesValues(DB::table('ts_micro_events')->timeSeries('at', '2026-10-26', $half, 'day')))->toBe(['2026-10-26' => 1]);
    });

    it('takes an instant as an end, the last one included', function () {
        seriesRows([['2026-10-26 00:00:00'], ['2026-10-26 12:00:00'], ['2026-10-26 12:00:01']]);

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-26T08:00:00+08:00', '2026-10-26T20:00:00+08:00', 'day');

        expect(seriesValues($series))->toBe(['2026-10-26' => 2]);
    });
});

describe('the buckets', function () {
    it('does not let the last day of a 31-day range replace the first', function () {
        seriesRows([['2026-09-30 16:00:00', 3], ['2026-10-31 15:59:59', 5]]); // 1 Oct 00:00 and 31 Oct 23:59:59 in Kuala Lumpur

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-31', 'day', ['sum', 'amount']);
        $values = seriesValues($series);

        expect($series)->toHaveCount(31)
            ->and($values['2026-10-01'])->toBe(3)
            ->and($values['2026-10-31'])->toBe(5)
            ->and(array_sum($values))->toBe(8)
            ->and($series->first()['label'])->toBe('1 Oct')
            ->and($series->last()['label'])->toBe('31 Oct');
    });

    it('keeps the months of two years apart', function () {
        seriesRows([['2025-03-10 00:00:00'], ['2026-03-10 00:00:00'], ['2026-03-11 00:00:00']]);

        $series = DB::table('ts_events')->timeSeries('at', '2025-01-01', '2026-12-31', 'month');

        expect($series)->toHaveCount(24)
            ->and($series->first())->toBe(['period' => '2025-01', 'label' => 'Jan 2025', 'value' => 0])
            ->and(seriesValues($series)['2025-03'])->toBe(1)
            ->and(seriesValues($series)['2026-03'])->toBe(2)
            ->and($series->last()['period'])->toBe('2026-12');
    });

    it('buckets by month on the viewer\'s calendar', function () {
        seriesRows([['2026-09-30 16:00:00'], ['2026-09-30 15:59:59']]); // 1 Oct 00:00 and 30 Sep 23:59:59 in Kuala Lumpur

        expect(seriesValues(DB::table('ts_events')->timeSeries('at', '2026-09-01', '2026-10-31', 'month')))->toBe(['2026-09' => 1, '2026-10' => 1]);
    });

    it('buckets by year on the viewer\'s calendar', function () {
        seriesRows([['2026-12-31 16:00:00'], ['2026-12-31 15:59:59'], ['2024-06-01 00:00:00']]);

        $series = DB::table('ts_events')->timeSeries('at', '2024-01-01', '2027-12-31', 'year');

        expect($series->all())->toBe([
            ['period' => '2024', 'label' => '2024', 'value' => 1],
            ['period' => '2025', 'label' => '2025', 'value' => 0],
            ['period' => '2026', 'label' => '2026', 'value' => 1],
            ['period' => '2027', 'label' => '2027', 'value' => 1], // 2027-01-01 00:00 in Kuala Lumpur
        ]);
    });

    it('buckets by week, keyed by the Monday', function () {
        // 2026-10-26 is a Monday. Sunday the 25th 23:00 local and Monday 00:00 local are different weeks.
        seriesRows([['2026-10-25 15:00:00'], ['2026-10-25 16:00:00'], ['2026-11-01 15:59:59'], ['2026-11-01 16:00:00']]);

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-20', '2026-11-03', 'week');

        expect($series->all())->toBe([
            ['period' => '2026-10-19', 'label' => '19 Oct', 'value' => 1],
            ['period' => '2026-10-26', 'label' => '26 Oct', 'value' => 2],
            ['period' => '2026-11-02', 'label' => '2 Nov', 'value' => 1],
        ]);
    });

    it('buckets by week and month on the viewer\'s calendar when the app is stored in another zone', function () {
        // the app writes Kuala Lumpur time (UTC+8); the viewer reads UTC
        config()->set('app.timezone', 'Asia/Kuala_Lumpur');

        // stored 07:59:59 and 08:00:00 on the 26th are 23:59:59 on Sunday the 25th and 00:00 on Monday the 26th in UTC; likewise 31 Oct / 1 Nov
        seriesRows([['2026-10-26 07:59:59'], ['2026-10-26 08:00:00'], ['2026-11-01 07:59:59'], ['2026-11-01 08:00:00']]);

        $week = DB::table('ts_events')->timeSeries('at', '2026-10-19', '2026-10-30', 'week', 'count', 'UTC');
        $month = DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-11-30', 'month', 'count', 'UTC');

        expect(seriesValues($week))->toBe(['2026-10-19' => 1, '2026-10-26' => 1])
            ->and(seriesValues($month))->toBe(['2026-10' => 3, '2026-11' => 1]);
    });

    it('buckets a week range across the New Year, keyed by the Monday', function () {
        // 2027-01-01 is a Friday, so the week of Monday 28 Dec holds the New Year; Sunday 3 Jan 23:59:59 and Monday 4 Jan 00:00 local split it
        seriesRows([['2026-12-27 16:00:00'], ['2026-12-28 16:00:00'], ['2026-12-31 16:00:00'], ['2027-01-03 15:59:59'], ['2027-01-03 16:00:00'], ['2027-01-10 16:00:00']]);

        // from a Tuesday: the first week is the one that holds it, and the row before the range (Monday 28 Dec 00:00) stays out
        $series = DB::table('ts_events')->timeSeries('at', '2026-12-29', '2027-01-11', 'week');

        expect($series->all())->toBe([
            ['period' => '2026-12-28', 'label' => '28 Dec', 'value' => 3],
            ['period' => '2027-01-04', 'label' => '4 Jan', 'value' => 1],
            ['period' => '2027-01-11', 'label' => '11 Jan', 'value' => 1],
        ]);
    });

    it('fills a gap with 0, in order', function () {
        seriesRows([['2026-10-02 00:00:00'], ['2026-10-06 00:00:00'], ['2026-10-06 01:00:00']]);

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-07');

        expect($series->pluck('value')->all())->toBe([0, 1, 0, 0, 0, 2, 0])
            ->and($series->pluck('period')->all())->toBe(['2026-10-01', '2026-10-02', '2026-10-03', '2026-10-04', '2026-10-05', '2026-10-06', '2026-10-07']);
    });

    it('returns every bucket for an empty table', function () {
        expect(DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-03')->pluck('value')->all())->toBe([0, 0, 0]);
    });

    it('picks the interval from the length of the range', function () {
        $pick = fn ($from, $to) => DB::table('ts_events')->timeSeries('at', $from, $to)->first()['period'];

        expect($pick('2026-10-01', '2026-10-31'))->toBe('2026-10-01')  // 31 days: day
            ->and($pick('2026-09-01', '2026-11-30'))->toBe('2026-08-31') // 91 days: week, from the Monday of the first
            ->and($pick('2025-01-01', '2026-12-31'))->toBe('2025-01')    // two years: month
            ->and($pick('2020-01-01', '2026-12-31'))->toBe('2020');      // longer: year
    });
});

describe('the aggregate', function () {
    it('sums a column', function () {
        seriesRows([['2026-10-01 00:00:00', 10], ['2026-10-01 01:00:00', 5], ['2026-10-02 00:00:00', 7]]);

        $series = DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-03', 'day', ['sum', 'amount']);

        expect($series->pluck('value')->all())->toBe([15, 7, 0]);
    });

    it('averages, takes the smallest and the largest, and counts by name', function () {
        seriesRows([['2026-10-01 00:00:00', 10], ['2026-10-01 01:00:00', 5]]);

        $of = fn ($aggregate) => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-01', 'day', $aggregate)->first()['value'];

        expect($of(['avg', 'amount']))->toBe(7.5)
            ->and($of(['min', 'amount']))->toBe(5)
            ->and($of(['max', 'amount']))->toBe(10)
            ->and($of('count'))->toBe(2)
            ->and($of(['count']))->toBe(2);
    });
});

describe('the query', function () {
    it('keeps the wheres of the query, and drops its selects and ordering', function () {
        seriesRows([['2026-10-01 00:00:00'], ['2026-10-01 01:00:00'], ['2026-10-02 00:00:00']]);
        DB::table('ts_events')->where('at', '2026-10-01 01:00:00')->update(['kind' => 'a']);
        DB::table('ts_events')->where('at', '2026-10-01 00:00:00')->update(['kind' => 'b']);

        $series = TimeSeriesEvent::query()->select('kind')->where('kind', 'b')->orderBy('id', 'desc')->timeSeries('at', '2026-10-01', '2026-10-02');

        expect($series->pluck('value')->all())->toBe([1, 0]);
    });

    it('does not change the query it is called on', function () {
        $query = TimeSeriesEvent::query()->where('kind', 'b');
        $sql = $query->toSql();

        $query->timeSeries('at', '2026-10-01', '2026-10-02');

        expect($query->toSql())->toBe($sql)->and($query->getBindings())->toBe(['b']);
    });

    it('keeps an orWhere inside the date range', function () {
        // the 5th is before the range but inside its first month bucket, where a flat `kind = a OR (kind = b AND range)` would count it
        seriesRows([['2026-10-05 00:00:00'], ['2026-10-15 00:00:00'], ['2026-10-20 00:00:00'], ['2026-10-25 00:00:00']]);
        DB::table('ts_events')->whereIn('at', ['2026-10-05 00:00:00', '2026-10-15 00:00:00'])->update(['kind' => 'a']);
        DB::table('ts_events')->where('at', '2026-10-20 00:00:00')->update(['kind' => 'b']);
        DB::table('ts_events')->where('at', '2026-10-25 00:00:00')->update(['kind' => 'c']);

        $eloquent = TimeSeriesEvent::query()->where('kind', 'a')->orWhere('kind', 'b');
        $plain = DB::table('ts_events')->where('kind', 'a')->orWhere('kind', 'b');

        expect(seriesValues($eloquent->timeSeries('at', '2026-10-10', '2026-10-31', 'month')))->toBe(['2026-10' => 2])
            ->and(seriesValues($plain->timeSeries('at', '2026-10-10', '2026-10-31', 'month')))->toBe(['2026-10' => 2])
            ->and(seriesValues($plain->timeSeries('at', '2026-10-10', '2026-10-31', 'week')))->toBe(['2026-10-05' => 0, '2026-10-12' => 1, '2026-10-19' => 1, '2026-10-26' => 0]);
    });

    it('takes a qualified column', function () {
        seriesRows([['2026-10-01 00:00:00']]);

        expect(seriesValues(TimeSeriesEvent::query()->timeSeries('ts_events.at', '2026-10-01', '2026-10-01', 'day', ['sum', 'ts_events.amount'])))->toBe(['2026-10-01' => 1]);
    });
});

describe('what it refuses', function () {
    it('refuses a column, an aggregate or an interval it cannot trust', function (callable $call, string $message) {
        expect($call)->toThrow(InvalidArgumentException::class, $message);
    })->with([
        'a column with SQL in it' => [fn () => DB::table('ts_events')->timeSeries('at) or 1=1 --', '2026-10-01', '2026-10-02'), 'is not a column name'],
        'an aggregate column with SQL in it' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02', 'day', ['sum', 'amount) from x; --']), 'is not a column name'],
        'an unknown function' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02', 'day', 'drop'), 'aggregate must be one of'],
        'a sum with no column' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02', 'day', 'sum'), 'needs a column'],
        'an unknown interval' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02', 'hour'), 'interval must be one of'],
        'a range that ends first' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-05', '2026-10-01'), 'ends before it starts'],
        'a range reversed by one day' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-02', '2026-10-01'), 'ends before it starts'],
        'a query that groups' => [fn () => DB::table('ts_events')->groupBy('kind')->timeSeries('at', '2026-10-01', '2026-10-02'), 'with groupBy'],
        'a query with a having' => [fn () => DB::table('ts_events')->groupBy('kind')->having('kind', '>', 'a')->timeSeries('at', '2026-10-01', '2026-10-02'), 'groupBy, having'],
        'a query with a limit' => [fn () => DB::table('ts_events')->limit(5)->timeSeries('at', '2026-10-01', '2026-10-02'), 'with limit'],
        'a query with an offset' => [fn () => DB::table('ts_events')->offset(5)->timeSeries('at', '2026-10-01', '2026-10-02'), 'with offset'],
        'a distinct query' => [fn () => DB::table('ts_events')->distinct()->timeSeries('at', '2026-10-01', '2026-10-02'), 'with distinct'],
        'a union' => [fn () => DB::table('ts_events')->union(DB::table('ts_events'))->timeSeries('at', '2026-10-01', '2026-10-02'), 'with union'],
        'an Eloquent query that groups' => [fn () => TimeSeriesEvent::query()->groupBy('kind')->timeSeries('at', '2026-10-01', '2026-10-02'), 'with groupBy'],
        'a date that is not one' => [fn () => DB::table('ts_events')->timeSeries('at', 'not a date', '2026-10-01'), 'could not read'],
        'a zone that is not one' => [fn () => DB::table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02', 'day', 'count', 'Mars/Base'), 'could not read'],
        'a series too long to draw' => [fn () => DB::table('ts_events')->timeSeries('at', '1970-01-01', '2026-10-01', 'day'), 'more than 5000 buckets'],
    ]);

    it('names a database it does not write SQL for', function () {
        config()->set('database.connections.sqlsrv_dry', ['driver' => 'sqlsrv', 'host' => '127.0.0.1', 'database' => 'dry', 'username' => 'dry', 'password' => '']);

        expect(fn () => DB::connection('sqlsrv_dry')->table('ts_events')->timeSeries('at', '2026-10-01', '2026-10-02'))
            ->toThrow(InvalidArgumentException::class, "'sqlsrv' database driver");
    });
});

describe('the SQL per database', function () {
    it('shifts by numeric offsets on MySQL, so no timezone tables are needed', function () {
        expect(TimeSeries::bucketSql('mysql', '`at`', 'day', 0, 480))->toBe("DATE_FORMAT(CONVERT_TZ(`at`, '+00:00', '+08:00'), '%Y-%m-%d')")
            ->and(TimeSeries::bucketSql('mariadb', '`at`', 'month', 480, -300))->toBe("DATE_FORMAT(CONVERT_TZ(`at`, '+08:00', '-05:00'), '%Y-%m')")
            ->and(TimeSeries::bucketSql('mysql', '`at`', 'year', 330, 330))->toBe("DATE_FORMAT(`at`, '%Y')")
            ->and(TimeSeries::bucketSql('mysql', '`at`', 'week', 0, 345))->toContain("CONVERT_TZ(`at`, '+00:00', '+05:45')")->toContain('WEEKDAY(');
    });

    it('shifts by minutes on SQLite and by an interval on PostgreSQL', function () {
        expect(TimeSeries::bucketSql('sqlite', '"at"', 'day', 0, 480))->toBe("strftime('%Y-%m-%d', \"at\", '+480 minutes')")
            ->and(TimeSeries::bucketSql('sqlite', '"at"', 'week', 0, -300))->toBe("strftime('%Y-%m-%d', \"at\", '-300 minutes', '-6 days', 'weekday 1')")
            ->and(TimeSeries::bucketSql('pgsql', '"at"', 'day', 0, 480))->toBe("to_char((\"at\"::timestamp + interval '480 minutes'), 'YYYY-MM-DD')")
            ->and(TimeSeries::bucketSql('pgsql', '"at"', 'week', 0, 0))->toBe("to_char(date_trunc('week', \"at\"::timestamp), 'YYYY-MM-DD')");
    });
});
