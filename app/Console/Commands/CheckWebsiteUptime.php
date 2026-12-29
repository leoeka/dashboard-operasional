<?php

namespace App\Console\Commands;

use App\Services\Renewal\UptimeMonitor;
use Illuminate\Console\Command;

class CheckWebsiteUptime extends Command
{
    protected $signature = 'websites:check-uptime';

    protected $description = 'Cek apakah website klien online (REN-07)';

    public function handle(UptimeMonitor $monitor): int
    {
        $result = $monitor->checkAll();
        $this->line("Dicek: {$result['checked']}, down: {$result['down']}" . ($result['checker_problem'] ? ' (server pemantau bermasalah, hasil diabaikan)' : ''));

        return self::SUCCESS;
    }
}
