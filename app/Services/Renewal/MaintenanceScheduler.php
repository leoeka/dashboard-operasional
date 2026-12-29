<?php

namespace App\Services\Renewal;

use App\Models\MaintenanceLog;
use App\Models\MaintenanceTask;
use App\Models\OpsAlert;
use App\Services\Finance\FinanceClock;
use Carbon\CarbonImmutable;

/**
 * Membuat pekerjaan dari jadwal maintenance berulang (REN-06) dan menandai yang terlambat.
 *
 * Sistem hanya membuat daftar tugas; tidak ada update yang dijalankan otomatis
 * di website produksi.
 */
class MaintenanceScheduler
{
    private const MAX_CATCH_UP = 3;

    public function __construct(private FinanceClock $clock)
    {
    }

    public function generateDue(): int
    {
        $horizon = $this->clock->today()->addDays((int) config('renewal.maintenance_lead_days', 3));
        $created = 0;

        MaintenanceTask::where('active', true)
            ->whereDate('next_due_on', '<=', $horizon->toDateString())
            ->with('website:id,status')
            ->chunkById(100, function ($tasks) use ($horizon, &$created) {
                foreach ($tasks as $task) {
                    if ($task->website?->status !== 'active') {
                        continue;
                    }
                    $created += $this->generateFor($task, $horizon);
                }
            });

        return $created;
    }

    public function generateFor(MaintenanceTask $task, CarbonImmutable $horizon): int
    {
        // Semua tanggal jatuh tempo sampai horizon. Jadwal yang lama tertinggal
        // tidak membanjiri daftar: hanya beberapa periode terakhir yang dibuat.
        $dates = [];
        $due = CarbonImmutable::parse($task->next_due_on)->startOfDay();
        for ($i = 0; $due->lte($horizon) && $i < 500; $i++) {
            $dates[] = $due;
            $due = $task->nextAfter($due);
        }

        $created = 0;
        foreach (array_slice($dates, -self::MAX_CATCH_UP) as $date) {
            // whereDate, bukan firstOrCreate: kolom tanggal disimpan berbeda di MySQL dan SQLite.
            if (MaintenanceLog::where('maintenance_task_id', $task->id)->whereDate('due_on', $date->toDateString())->exists()) {
                continue;
            }
            $log = MaintenanceLog::create([
                'maintenance_task_id' => $task->id, 'due_on' => $date->toDateString(),
                'client_website_id' => $task->client_website_id, 'type' => $task->type, 'title' => $task->title,
                'assignee_id' => $task->assignee_id, 'description' => $task->notes, 'status' => 'todo',
            ]);
            $log->events()->create(['to_status' => 'todo', 'note' => 'Dibuat otomatis dari jadwal ' . $task->frequencyLabel() . '.']);
            $created++;
        }

        $task->forceFill(['next_due_on' => $due->toDateString()])->save();

        return $created;
    }

    public function flagOverdue(): int
    {
        $raised = 0;
        MaintenanceLog::whereIn('status', ['todo', 'in_progress'])
            ->whereDate('due_on', '<', $this->clock->today()->toDateString())
            ->with('website:id,domain')
            ->each(function (MaintenanceLog $log) use (&$raised) {
                $alert = OpsAlert::raise("maint:{$log->id}:overdue", 'maintenance', "Maintenance terlambat: {$log->title}",
                    ($log->website?->domain ?? '') . ' · jatuh tempo ' . $log->due_on->format('d-m-Y'), 'warning', route('renewal.maintenance', [], false));
                $raised += $alert ? 1 : 0;
            });

        return $raised;
    }
}
