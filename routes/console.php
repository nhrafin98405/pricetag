<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Membership Expiry Scheduler
|--------------------------------------------------------------------------
|
| Automatically expire memberships whose validity has ended.
|
*/

Schedule::command('memberships:expire --limit=500')
    ->everyMinute()
    ->withoutOverlapping(5);

/*
|--------------------------------------------------------------------------
| Membership Email Reminder Scheduler
|--------------------------------------------------------------------------
|
| Dispatch due membership expiry reminder emails.
|
*/

Schedule::command('memberships:dispatch-expiry-reminders --limit=100')
    ->everyMinute()
    ->withoutOverlapping(5);

/*
|--------------------------------------------------------------------------
| Promotional Email Campaign Scheduler
|--------------------------------------------------------------------------
|
| Dispatch scheduled promotional campaigns when their
| scheduled date and time have arrived.
|
*/

Schedule::command('email-campaigns:dispatch-scheduled --limit=50')
    ->everyMinute()
    ->withoutOverlapping(5);
