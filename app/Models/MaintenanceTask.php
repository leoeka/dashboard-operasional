<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jadwal maintenance berulang per website (REN-06).
 */
class MaintenanceTask extends Model
{
    protected $fillable = ['client_website_id', 'type', 'title', 'frequency', 'next_due_on', 'assignee_id', 'notes', 'active'];

    protected $casts = [
        'next_due_on' => 'date',
        'active' => 'boolean',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(ClientWebsite::class, 'client_website_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    public function nextAfter(CarbonImmutable $date): CarbonImmutable
    {
        return match ($this->frequency) {
            'weekly' => $date->addWeek(),
            'quarterly' => $date->addMonthsNoOverflow(3),
            'yearly' => $date->addYearNoOverflow(),
            default => $date->addMonthNoOverflow(),
        };
    }

    public function frequencyLabel(): string
    {
        return config('renewal.maintenance_frequencies.' . $this->frequency, $this->frequency);
    }

    public function typeLabel(): string
    {
        return config('renewal.maintenance_types.' . $this->type, $this->type);
    }
}
