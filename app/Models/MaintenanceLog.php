<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu pekerjaan maintenance (REN-08): dari jadwal berulang atau dicatat manual.
 */
class MaintenanceLog extends Model
{
    protected $fillable = [
        'client_website_id', 'maintenance_task_id', 'type', 'title', 'due_on', 'status', 'assignee_id',
        'description', 'result', 'attachment_path', 'done_at', 'created_by',
    ];

    protected $casts = [
        'due_on' => 'date',
        'done_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'todo'];

    public function website(): BelongsTo
    {
        return $this->belongsTo(ClientWebsite::class, 'client_website_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTask::class, 'maintenance_task_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MaintenanceLogEvent::class)->latest()->latest('id');
    }

    public function statusLabel(): string
    {
        return config('renewal.maintenance_statuses.' . $this->status . '.label', $this->status);
    }

    public function statusColor(): string
    {
        return config('renewal.maintenance_statuses.' . $this->status . '.color', 'slate');
    }

    public function typeLabel(): string
    {
        return config('renewal.maintenance_types.' . $this->type, $this->type);
    }

    public function isOverdue(): bool
    {
        return $this->due_on && in_array($this->status, ['todo', 'in_progress'], true)
            && $this->due_on->lt(now(config('finance.timezone'))->startOfDay());
    }
}
