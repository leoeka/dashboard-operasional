<?php

namespace App\Http\Controllers;

use App\Mail\FinanceRenewalReminderMail;
use App\Models\FinanceReminderLog;
use App\Models\Invoice;
use App\Models\OpsAlert;
use App\Services\InvoicePdfService;
use App\Services\Renewal\ReminderApprovals;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Antrean persetujuan email reminder + invoice ke klien (REN-02, REN-03, REN-04).
 */
class RenewalApprovalController extends Controller
{
    public function index(Request $request)
    {
        $show = in_array($request->query('show'), ['awaiting', 'done'], true) ? $request->query('show') : 'awaiting';

        $logs = FinanceReminderLog::query()
            ->when($show === 'awaiting', fn ($q) => $q->where('approval_status', FinanceReminderLog::AWAITING_APPROVAL)->where('status', '!=', FinanceReminderLog::SENT))
            ->when($show === 'done', fn ($q) => $q->whereIn('approval_status', [FinanceReminderLog::APPROVED, FinanceReminderLog::REJECTED]))
            ->with(['invoice:id,invoice_number,client_id,project_id,billing_subscription_id,amount,due_date,status', 'invoice.client:id,company_name', 'invoice.project.client:id,company_name', 'subscription:id,name,service_type,client_website_id', 'subscription.website:id,domain', 'approver:id,name'])
            ->orderBy($show === 'awaiting' ? 'scheduled_for' : 'approved_at', $show === 'awaiting' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('renewal.approvals', compact('logs', 'show'));
    }

    public function show(FinanceReminderLog $log)
    {
        $log->load(['invoice.subscription.website', 'invoice.client', 'invoice.project.client', 'approver:id,name']);
        $invoice = $log->invoice;
        abort_unless($invoice, 404);

        $mail = new FinanceRenewalReminderMail($invoice, $log);
        try {
            $preview = $mail->previewHtml();
        } catch (\Throwable $e) {
            Log::warning('Pratinjau email renewal gagal.', ['log_id' => $log->id, 'error' => $e->getMessage()]);
            $preview = null;
        }

        $client = $invoice->billableClient();

        return view('renewal.approval', [
            'log' => $log,
            'invoice' => $invoice,
            'client' => $client,
            'preview' => $preview,
            'defaultSubject' => $mail->defaultSubject(),
            'defaultIntro' => $mail->intro(),
            'recipient' => $log->recipient ?: $client?->billingEmail(),
            'firstItem' => $invoice->items->first(),
            // Rincian invoice hanya bisa diubah pada email pertama (yang pertama kali melampirkan invoice).
            'editableInvoice' => !in_array($invoice->status, ['paid', 'cancelled'], true) && !$log->wasSent()
                && $invoice->subscription && $log->days_before === app(\App\Services\Finance\ReminderPolicy::class)->invoiceCreationThreshold($invoice->subscription)
                && !$invoice->reminderLogs()->where('status', FinanceReminderLog::SENT)->exists(),
        ]);
    }

    public function approve(Request $request, FinanceReminderLog $log, ReminderApprovals $approvals)
    {
        $data = $request->validate([
            'recipient' => ['required', 'email:rfc', 'max:255'],
            'confirm_recipient' => ['accepted'],
            'subject' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string', 'max:3000'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'confirm_recipient.accepted' => 'Centang konfirmasi bahwa alamat email penerima sudah benar.',
            'recipient.email' => 'Alamat email penerima tidak valid.',
        ]);

        // Pembuka/subjek yang tidak diubah tetap memakai teks bawaan (tidak disimpan sebagai override).
        $mail = new FinanceRenewalReminderMail($log->invoice, $log);
        if (trim((string) ($data['subject'] ?? '')) === trim($mail->defaultSubject())) {
            $data['subject'] = null;
        }
        if (trim((string) ($data['intro'] ?? '')) === trim($mail->intro())) {
            $data['intro'] = null;
        }

        try {
            $approvals->approve($log, $data, $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        OpsAlert::where('dedupe_key', 'approval:' . $log->id)->update(['read_at' => now()]);

        return redirect()->route('renewal.approvals.index')->with('success', "Email {$log->label()} disetujui dan masuk antrean kirim ke {$data['recipient']}.");
    }

    public function reject(Request $request, FinanceReminderLog $log, ReminderApprovals $approvals)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $approvals->reject($log, $data['reason'] ?? null, $request->user());
        OpsAlert::where('dedupe_key', 'approval:' . $log->id)->update(['read_at' => now()]);

        return redirect()->route('renewal.approvals.index')->with('success', "Email {$log->label()} tidak dikirim.");
    }

    /** Simpan perubahan rincian invoice tanpa mengirim email (REN-04: preview & edit dulu). */
    public function saveInvoice(Request $request, FinanceReminderLog $log, ReminderApprovals $approvals)
    {
        $invoice = $log->invoice;
        abort_unless($invoice, 404);
        if (in_array($invoice->status, ['paid', 'cancelled'], true) || $log->wasSent()
            || $invoice->reminderLogs()->where('status', FinanceReminderLog::SENT)->exists()) {
            return back()->with('error', 'Invoice ini sudah terkirim ke klien atau sudah lunas, jadi tidak bisa diubah lagi.');
        }

        $data = $request->validate([
            'unit_price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $approvals->adjustInvoice($invoice, (float) $data['unit_price'], (float) ($data['discount'] ?? 0), (float) ($data['tax'] ?? 0), $data['notes'] ?? null);

        return back()->withInput($request->only(['recipient', 'subject', 'intro']))
            ->with('success', 'Rincian invoice disimpan (total Rp ' . number_format((float) $invoice->fresh()->amount, 0, ',', '.') . '). Periksa PDF-nya, lalu kirim bila sudah benar.');
    }

    /** Pratinjau PDF invoice yang akan dilampirkan. */
    public function invoicePdf(Invoice $invoice, InvoicePdfService $pdf)
    {
        return response($pdf->render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $invoice->invoice_number . '.pdf"',
        ]);
    }
}
