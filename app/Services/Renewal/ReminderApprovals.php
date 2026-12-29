<?php

namespace App\Services\Renewal;

use App\Models\FinanceReminderLog;
use App\Models\Invoice;
use App\Models\RenewalCase;
use App\Models\User;
use App\Services\Finance\MailReminderDispatcher;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan email reminder + invoice sebelum dikirim ke klien (REN-02, REN-03, REN-04).
 */
class ReminderApprovals
{
    public function __construct(private MailReminderDispatcher $mail, private RenewalTracker $tracker)
    {
    }

    /**
     * @param  array{recipient:string, subject:?string, intro:?string, unit_price?:?float, discount?:?float, tax?:?float, notes?:?string}  $data
     *
     * @throws \RuntimeException
     */
    public function approve(FinanceReminderLog $log, array $data, User $user): void
    {
        $invoice = $log->invoice;
        if (!$invoice || in_array($invoice->status, ['paid', 'cancelled'], true)) {
            throw new \RuntimeException('Invoice sudah lunas atau dibatalkan; email tidak perlu dikirim.');
        }
        if ($log->wasSent()) {
            throw new \RuntimeException('Email ini sudah terkirim.');
        }

        DB::transaction(function () use ($log, $invoice, $data, $user) {
            // Angka invoice hanya boleh berubah sebelum invoice pernah terkirim ke klien.
            if (array_key_exists('unit_price', $data) && $data['unit_price'] !== null
                && !$invoice->reminderLogs()->where('status', FinanceReminderLog::SENT)->exists()) {
                $this->adjustInvoice($invoice, (float) $data['unit_price'], (float) ($data['discount'] ?? 0), (float) ($data['tax'] ?? 0), $data['notes'] ?? null);
            }

            $log->forceFill([
                'approval_status' => FinanceReminderLog::APPROVED,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'email_subject' => filled($data['subject'] ?? null) ? trim($data['subject']) : null,
                'email_intro' => filled($data['intro'] ?? null) ? trim($data['intro']) : null,
                'recipient' => $data['recipient'],
                'rejection_reason' => null,
            ])->save();
        });

        // Antre kirim email (+WhatsApp bila klien punya nomor); status "Terkirim" diisi job pengirim.
        $this->mail->send($invoice->fresh(), $log->fresh(), $data['recipient']);

        $case = $this->caseFor($log);
        if ($case && $case->status === RenewalCase::DEFAULT_STATUS) {
            $case->moveTo('penawaran_dikirim', "Email {$log->label()} disetujui {$user->name} dan dikirim ke {$data['recipient']}.", $user->id, true);
        } elseif ($case) {
            $case->moveTo($case->status, "Email {$log->label()} disetujui {$user->name} dan dikirim ke {$data['recipient']}.", $user->id, true);
        }
    }

    public function reject(FinanceReminderLog $log, ?string $reason, User $user): void
    {
        $log->forceFill([
            'approval_status' => FinanceReminderLog::REJECTED,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'rejection_reason' => $reason ? mb_substr($reason, 0, 255) : null,
        ])->save();

        $case = $this->caseFor($log);
        $case?->moveTo($case->status, "Email {$log->label()} tidak dikirim ({$user->name})" . ($reason ? ": {$reason}" : '.'), $user->id, true);
    }

    /** Ubah rincian invoice sebelum disetujui (REN-04). Nomor invoice tidak berubah. */
    public function adjustInvoice(Invoice $invoice, float $unitPrice, float $discount, float $tax, ?string $notes): void
    {
        $items = collect($invoice->getRawOriginal('items') ? json_decode($invoice->getRawOriginal('items'), true) : [])->values()->all();
        if ($items === []) {
            $items = [['description' => $invoice->subscription?->name ?? 'Perpanjangan layanan', 'quantity' => 1, 'position' => 0]];
        }
        $quantity = max(1, (float) ($items[0]['quantity'] ?? 1));
        $items[0]['unit_price'] = $unitPrice;
        $items[0]['total'] = $unitPrice * $quantity;
        $subtotal = collect($items)->sum(fn ($i) => (float) ($i['total'] ?? 0));
        $total = max(0, $subtotal - $discount + $tax);

        $invoice->forceFill([
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => $tax,
            'amount' => $total,
            'notes' => $notes ?? $invoice->notes,
        ])->save();
    }

    private function caseFor(FinanceReminderLog $log): ?RenewalCase
    {
        $invoice = $log->invoice;
        if (!$invoice?->billing_subscription_id) {
            return null;
        }

        $case = RenewalCase::where('invoice_id', $invoice->id)->first()
            ?? RenewalCase::where('billing_subscription_id', $invoice->billing_subscription_id)
                ->whereDate('renewal_date', optional($invoice->billing_period_start)->toDateString() ?? $invoice->due_date)
                ->first();

        if (!$case && $invoice->billing_period_start) {
            $case = RenewalCase::create([
                'billing_subscription_id' => $invoice->billing_subscription_id,
                'invoice_id' => $invoice->id,
                'renewal_date' => $invoice->billing_period_start,
                'status' => RenewalCase::DEFAULT_STATUS,
                'status_changed_at' => now(),
            ]);
        }

        return $case;
    }
}
