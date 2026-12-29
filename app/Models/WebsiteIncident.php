<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gangguan website (down) yang terdeteksi monitoring uptime (REN-07).
 */
class WebsiteIncident extends Model
{
    protected $fillable = ['client_website_id', 'started_at', 'resolved_at', 'reason', 'http_code'];

    protected $casts = [
        'started_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function website(): BelongsTo
    {
        return $this->belongsTo(ClientWebsite::class, 'client_website_id');
    }

    public function durationLabel(): string
    {
        $minutes = (int) $this->started_at->diffInMinutes($this->resolved_at ?? now());

        return $minutes < 60 ? "{$minutes} menit" : intdiv($minutes, 60) . ' jam ' . ($minutes % 60) . ' menit';
    }
}
