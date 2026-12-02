<?php

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `timeSeries()` on a real MySQL or MariaDB server. CI has none, so this runs only when `ATOM_TEST_MYSQL_DATABASE` names a scratch
 * database (host `ATOM_TEST_MYSQL_HOST`, default 127.0.0.1; user `ATOM_TEST_MYSQL_USER`, default root; password `ATOM_TEST_MYSQL_PASSWORD`).
 * It creates and drops one table, `ts_mysql_events`, and touches nothing else.
 */
beforeEach(function () {
    $database = env('ATOM_TEST_MYSQL_DATABASE');

    if (! $database) {
        $this->markTestSkipped('Set ATOM_TEST_MYSQL_DATABASE to a scratch database to run timeSeries() against MySQL.');
    }

    config()->set('database.connections.mysql_series', [
        'driver' => 'mysql',
        'host' => env('ATOM_TEST_MYSQL_HOST', '127.0.0.1'),
        'port' => env('ATOM_TEST_MYSQL_PORT', 3306),
        'database' => $database,
        'username' => env('ATOM_TEST_MYSQL_USER', 'root'),
        'password' => env('ATOM_TEST_MYSQL_PASSWORD', ''),
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
    ]);

    config()->set('app.timezone', 'UTC');
    Auth::setUser(new GenericUser(['id' => 1, 'timezone' => 'Asia/Kuala_Lumpur']));

    Schema::connection('mysql_series')->dropIfExists('ts_mysql_events');
    Schema::connection('mysql_series')->create('ts_mysql_events', function ($table) {
        $table->id();
        $table->dateTime('at');
        $table->integer('amount')->default(1);
    });

    DB::connection('mysql_series')->table('ts_mysql_events')->insert([
        ['at' => '2026-09-30 16:00:00', 'amount' => 3],  // 1 Oct 00:00 in Kuala Lumpur
        ['at' => '2026-10-25 16:00:00', 'amount' => 4],  // Monday 26 Oct 00:00
        ['at' => '2026-10-25 15:59:59', 'amount' => 6],  // Sunday 25 Oct 23:59:59
        ['at' => '2026-10-26 23:30:00', 'amount' => 10], // Tuesday 27 Oct 07:30
        ['at' => '2026-10-31 15:59:59', 'amount' => 5],  // 31 Oct 23:59:59
        ['at' => '2026-12-31 16:00:00', 'amount' => 7],  // 1 Jan 2027 00:00
    ]);
});

afterEach(function () {
    Auth::forgetUser();

    if (env('ATOM_TEST_MYSQL_DATABASE')) {
        Schema::connection('mysql_series')->dropIfExists('ts_mysql_events');
    }
});

it('buckets by the viewer\'s day, week, month and year', function () {
    $series = fn (...$args) => DB::connection('mysql_series')->table('ts_mysql_events')->timeSeries('at', ...$args)->pluck('value', 'period')->all();

    $days = $series('2026-10-01', '2026-10-31');

    expect($days)->toHaveCount(31)
        ->and($days['2026-10-01'])->toBe(1)
        ->and($days['2026-10-31'])->toBe(1)
        ->and($days['2026-10-27'])->toBe(1)
        ->and(array_sum($days))->toBe(5)
        ->and($series('2026-10-19', '2026-11-01', 'week'))->toBe(['2026-10-19' => 1, '2026-10-26' => 3]) // the 25th 23:59 is Sunday, in the week of the 19th
        ->and($series('2026-09-01', '2026-12-31', 'month'))->toBe(['2026-09' => 0, '2026-10' => 5, '2026-11' => 0, '2026-12' => 0])
        ->and($series('2026-01-01', '2027-12-31', 'year'))->toBe(['2026' => 5, '2027' => 1]);
});

it('sums, and reads another zone, with CONVERT_TZ on numeric offsets', function () {
    $table = DB::connection('mysql_series')->table('ts_mysql_events');

    $sum = $table->timeSeries('at', '2026-10-01', '2026-10-01', 'day', ['sum', 'amount']);
    $utc = $table->timeSeries('at', '2026-10-25', '2026-10-25', 'day', 'count', 'UTC');
    $newYork = $table->timeSeries('at', '2026-10-26', '2026-10-26', 'day', ['sum', 'amount'], 'America/New_York');

    expect($sum->first()['value'])->toBe(3)
        ->and($utc->first()['value'])->toBe(2) // 15:59:59 and 16:00:00 UTC on the 25th
        ->and($newYork->first()['value'])->toBe(10); // the 26th in New York (UTC-4) is 04:00 UTC on the 26th up to 03:59:59 on the 27th: only the 23:30 row
});
