<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Nightly database dump so a failed hard drive or an accidental bulk delete
// never means starting from zero. Requires a MySQL driver (see the command).
Schedule::command('backup:database')
    ->dailyAt('02:00')
    ->timezone(config('app.timezone'))
    ->onFailure(function () {
        report('Nightly database backup failed. Check storage/logs for details.');
    });

// Nightly cleanup of farmer records that have sat in the Trash for more than
// 30 days. Records that still have related interventions or complaints are
// always preserved (see the command). Requires `php artisan schedule:run` —
// see docs/farmers-trash.md for the Windows/WAMP setup.
Schedule::command('farmers:purge-trashed')
    ->dailyAt('03:00')
    ->timezone(config('app.timezone'))
    ->onFailure(function () {
        report('Trashed farmer cleanup failed. Check storage/logs for details.');
    });
