<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('smartmlro:purge-customer-imports')->hourly()->withoutOverlapping();
Schedule::command('smartmlro:purge-customer-drafts')->hourly()->withoutOverlapping();
Schedule::command('smartmlro:notify-case-escalations')->everyMinute()->withoutOverlapping(2);
Schedule::command('smartmlro:notify-case-workflow-stages')->everyMinute()->withoutOverlapping(2);

if (config('queue.default') === 'database') {
    Schedule::command('queue:work database --stop-when-empty --max-time=45 --timeout=60 --tries=2')
        ->everyMinute()
        ->withoutOverlapping(2);
}
