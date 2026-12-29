<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pipeline renewal (REN-05): satu baris per layanan per tanggal jatuh tempo.
 */
class RenewalCase extends Model
{
    public const DEFAULT_STATUS = 'perlu_dihubungi';

    protected $fillable = ['billing_subscription_id', 'invoice_id', 'renewal_date', 'status', 'status_changed_at', 'notes'];

    protected $casts = [
        'renewal_date' => 'date',
        'status_changed_at' => 'datetime',
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(FinanceSubscription::class, 'billing_subscription_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(RenewalCaseEvent::class)->latest()->latest('id');
    }

    public static function statuses(): array
    {
        return config('renewal.case_statuses');
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status]['label'] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::statuses()[$this->status]['color'] ?? 'slate';
    }

    public function isClosed(): bool
    {
        return in_array($this->status, ['diperpanjang', 'tidak_diperpanjang'], true);
    }

    /** Ubah status dan catat riwayatnya. Tidak melakukan apa-apa bila status sama dan tanpa catatan. */
    public function moveTo(string $status, ?string $note = null, ?int $userId = null, bool $automatic = false, ?string $attachment = null): void
    {
        $from = $this->status;
        if ($from === $status && blank($note) && !$attachment) {
            return;
        }

        $this->forceFill(['status' => $status, 'status_changed_at' => $from !== $status ? now() : $this->status_changed_at])->save();
        $this->events()->create([
            'from_status' => $from,
            'to_status' => $status,
            'note' => $note,
            'attachment_path' => $attachment,
            'automatic' => $automatic,
            'user_id' => $userId,
        ]);
    }
}
