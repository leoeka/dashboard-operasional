<?php

namespace App\Console\Commands;

use App\Services\Renewal\MaintenanceScheduler;
use App\Services\Renewal\OpsNotifier;
use App\Services\Renewal\RenewalTracker;
use App\Services\Renewal\UptimeMonitor;
use Illuminate\Console\Command;

/**
 * Pekerjaan harian Renewal & Maintenance: pipeline renewal, reminder internal,
 * jadwal maintenance, cek SSL, lalu email ringkasan ke tim.
 */
class RenewalDaily extends Command
{
    protected $signature = 'renewal:daily {--no-ssl : Lewati cek SSL}';

    protected $description = 'Sinkron pipeline renewal, reminder internal, maintenance, SSL, dan ringkasan email tim';

    public function handle(RenewalTracker $tracker, MaintenanceScheduler $maintenance, UptimeMonitor $uptime, OpsNotifier $notifier): int
    {
        $this->line('Pipeline baru: ' . $tracker->syncCases());
        $this->line('Reminder internal: ' . $tracker->raiseInternalReminders());
        $this->line('Tugas maintenance dibuat: ' . $maintenance->generateDue());
        $this->line('Maintenance terlambat: ' . $maintenance->flagOverdue());
        if (!$this->option('no-ssl')) {
            $this->line('Notifikasi SSL: ' . $uptime->checkSsl());
        }
        $this->line('Notifikasi diemail: ' . $notifier->sendDigest());

        return self::SUCCESS;
    }
}
