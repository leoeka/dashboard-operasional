<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Aset website klien (REN-01): satu domain beserta layanan, kontak, maintenance, dan monitoring.
 */
class ClientWebsite extends Model
{
    protected $fillable = [
        'client_id', 'project_id', 'name', 'url', 'domain', 'contact_name', 'contact_email', 'contact_phone',
        'notes', 'monitor_uptime', 'status',
    ];

    protected $casts = [
        'monitor_uptime' => 'boolean',
        'last_checked_at' => 'datetime',
        'ssl_expires_at' => 'datetime',
        'ssl_checked_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'active',
        'monitor_uptime' => true,
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(FinanceSubscription::class, 'client_website_id');
    }

    public function maintenanceTasks(): HasMany
    {
        return $this->hasMany(MaintenanceTask::class);
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(WebsiteIncident::class);
    }

    public function openIncident(): ?WebsiteIncident
    {
        return $this->incidents()->whereNull('resolved_at')->latest('started_at')->first();
    }

    public static function domainFromUrl(string $url): string
    {
        $url = trim($url);
        $host = parse_url(str_contains($url, '://') ? $url : 'https://' . $url, PHP_URL_HOST);

        return preg_replace('/^www\./', '', strtolower((string) ($host ?: $url)));
    }

    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);

        return str_contains($url, '://') ? $url : 'https://' . $url;
    }

    public function sslDaysLeft(): ?int
    {
        return $this->ssl_expires_at ? (int) floor(now()->diffInDays($this->ssl_expires_at, false)) : null;
    }

    /** @return array{label:string, color:string} */
    public function uptimeBadge(): array
    {
        if (!$this->monitor_uptime) {
            return ['label' => 'Tidak dipantau', 'color' => 'slate'];
        }

        return match ($this->last_check_status) {
            'up' => ['label' => 'Online', 'color' => 'emerald'],
            'slow' => ['label' => 'Lambat', 'color' => 'amber'],
            'down' => ['label' => 'Down', 'color' => 'red'],
            'error' => ['label' => 'Gagal dicek', 'color' => 'amber'],
            default => ['label' => 'Belum dicek', 'color' => 'slate'],
        };
    }
}
