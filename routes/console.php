<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// One scheduled billing entry, on purpose. It covers both recurring renewals
// and the legacy project-invoice reminders; scheduling those separately would
// let two runs reach the same invoice and send a client two reminders for it.
//
// The timezone is stated explicitly so 09:00 means 09:00 where the business
// actually is. The application itself stays on UTC — see config/billing.php.
// Instagram Studio: posting draf terjadwal yang sudah waktunya.
Schedule::command('instagram:publish-scheduled')->everyMinute()->withoutOverlapping();

Schedule::command('finance:process-renewals')
    ->dailyAt('09:00')
    ->timezone(config('finance.timezone'));

// Renewal & Maintenance: pipeline, reminder internal, maintenance, SSL, ringkasan email (pagi, sebelum
// jadwal reminder Finance jam 09.00 supaya invoice baru langsung masuk pipeline keesokan harinya).
Schedule::command('renewal:daily')
    ->dailyAt('08:00')
    ->timezone(config('finance.timezone'))
    ->withoutOverlapping();

// Setelah Finance membuat invoice & reminder, sinkron lagi supaya antrean persetujuan langsung lengkap.
Schedule::command('renewal:daily --no-ssl')
    ->dailyAt('09:15')
    ->timezone(config('finance.timezone'))
    ->withoutOverlapping();

// Monitoring uptime website klien.
Schedule::command('websites:check-uptime')->everyTenMinutes()->withoutOverlapping();

// Token Threads (60 hari) diperpanjang otomatis.
Schedule::command('social:refresh-tokens')->dailyAt('03:30')->timezone(config('finance.timezone'))->withoutOverlapping();
