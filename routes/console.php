<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Check subscription expiry daily at 8:00 AM
Schedule::command('subscriptions:check-expiry')->dailyAt('08:00');

// Check missed clock-ins every 5 minutes (each person is still notified only every 15 minutes)
// Guard: from 10 min before shift start. Admins: from 10 min after shift start. Both up to 1 hour after.
Schedule::command('shifts:check-missed-clockins')->everyFiveMinutes();

// Check missed clock-outs every 5 minutes (each person is still notified only every 15 minutes)
// Guard: from 10 min before shift end. Admins: from 10 min after shift end. Both up to 1 hour after.
Schedule::command('shifts:check-missed-clockouts')->everyFiveMinutes();

// Add tax_rate column to invoice_items across all tenant DBs (safe to run daily — skips if already done)
Schedule::command('tenants:add-tax-rate')->dailyAt('08:05');

// Employee document expiry reminders - Work Eligibility, Security & Driver's License (7 days before .. 14 days after expiry) - daily at 12:30 AM
Schedule::command('employees:document-expiry')->dailyAt('00:30');

// Daily database backup (master + default + all tenant DBs) -> Google Drive, keeps today + previous 5 days
Schedule::command('db:backup-drive')->dailyAt('02:30')->withoutOverlapping()->runInBackground();

// Delete old data (admin notifications older than 2 months, see config/data_cleanup.php) - enable when ready
Schedule::command('data:cleanup')->dailyAt('03:30');
