<?php

namespace App\Services\Finance;

use App\Models\FinanceReminderLog;
use App\Models\Invoice;
use App\Models\OpsAlert;

/**
 * Pintu persetujuan sebelum email reminder/invoice terkirim ke klien.
 *
 * Mode "approval" (bawaan): mesin renewal tetap menerbitkan invoice dan
 * mencatat reminder sesuai jadwal, tetapi email TIDAK dikirim. Reminder
 * ditandai "menunggu persetujuan" dan muncul di menu Renewal & Maintenance;
 * admin memeriksa, boleh mengedit, lalu menekan Kirim.
 *
 * Mode "auto": diteruskan langsung ke pengirim email (perilaku lama).
 */
class ApprovalReminderDispatcher implements ReminderDispatcher
{
    public function __construct(private MailReminderDispatcher $mail)
    {
    }

    public function send(Invoice $invoice, FinanceReminderLog $log, string $recipient): bool
    {
        if (config('renewal.client_email_mode', 'approval') === 'auto' || $log->approval_status === FinanceReminderLog::APPROVED) {
            return $this->mail->send($invoice, $log, $recipient);
        }

        if ($log->approval_status === FinanceReminderLog::REJECTED) {
            return false;
        }

        if ($log->approval_status !== FinanceReminderLog::AWAITING_APPROVAL) {
            $log->forceFill(['approval_status' => FinanceReminderLog::AWAITING_APPROVAL])->save();
        }

        $client = $invoice->billableClient();
        OpsAlert::raise(
            'approval:' . $log->id,
            'approval',
            'Email ' . $log->label() . ' menunggu persetujuan',
            ($client?->company_name ?? 'Klien') . ' · ' . ($invoice->subscription?->name ?? $invoice->invoice_number) . ' · ke ' . $recipient,
            'warning',
            route('renewal.approvals.show', $log, false),
        );

        // false = belum terkirim; log tetap "pending" sampai admin menyetujui.
        return false;
    }
}
