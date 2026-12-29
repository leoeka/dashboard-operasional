<?php

namespace App\Http\Controllers;

use App\Mail\RenewalConfirmationMail;
use App\Models\FinanceSubscription;
use App\Models\RenewalCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Pipeline status renewal per klien (REN-05).
 */
class RenewalCaseController extends Controller
{
    public function index(Request $request)
    {
        $statuses = RenewalCase::statuses();
        $status = array_key_exists((string) $request->query('status'), $statuses) ? $request->query('status') : null;
        $open = $request->query('show') !== 'all';

        $cases = RenewalCase::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when(!$status && $open, fn ($q) => $q->whereNotIn('status', ['diperpanjang', 'tidak_diperpanjang']))
            ->when($request->filled('type'), fn ($q) => $q->whereHas('subscription', fn ($s) => $s->where('service_type', $request->query('type'))))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->query('q') . '%';
                $q->whereHas('subscription', fn ($s) => $s->where('name', 'like', $term)
                    ->orWhereHas('client', fn ($c) => $c->where('company_name', 'like', $term))
                    ->orWhereHas('website', fn ($w) => $w->where('domain', 'like', $term)));
            })
            ->with(['subscription:id,client_id,client_website_id,name,service_type,amount', 'subscription.client:id,company_name', 'subscription.website:id,domain', 'invoice:id,invoice_number,status'])
            ->orderBy('renewal_date')
            ->paginate(25)
            ->withQueryString();

        $counts = RenewalCase::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('renewal.cases', compact('cases', 'statuses', 'status', 'counts', 'open'));
    }

    public function show(RenewalCase $case)
    {
        $case->load(['subscription.client', 'subscription.website', 'invoice', 'events.user:id,name']);
        $client = $case->subscription?->client;

        return view('renewal.case', [
            'case' => $case,
            'statuses' => RenewalCase::statuses(),
            'client' => $client,
            'confirmationSubject' => 'Konfirmasi Perpanjangan ' . ($case->subscription?->name ?? 'Layanan'),
            'confirmationBody' => $this->defaultConfirmation($case),
        ]);
    }

    public function update(Request $request, RenewalCase $case)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RenewalCase::statuses()))],
            'note' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf,webp'],
            'cancel_subscription' => ['nullable', 'boolean'],
            'send_confirmation' => ['nullable', 'boolean'],
            'confirmation_recipient' => ['required_if:send_confirmation,1', 'nullable', 'email:rfc', 'max:255'],
            'confirmation_subject' => ['required_if:send_confirmation,1', 'nullable', 'string', 'max:255'],
            'confirmation_body' => ['required_if:send_confirmation,1', 'nullable', 'string', 'max:5000'],
        ], [
            'attachment.mimes' => 'Bukti harus berupa gambar (JPG/PNG/WEBP) atau PDF.',
            'confirmation_recipient.required_if' => 'Isi email penerima konfirmasi.',
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('renewal/cases/' . $case->id, 'local')
            : null;

        $note = $data['note'] ?? null;

        if ($request->boolean('send_confirmation')) {
            try {
                Mail::to($data['confirmation_recipient'])->send(new RenewalConfirmationMail(
                    $data['confirmation_subject'], $data['confirmation_body'],
                    $case->subscription?->client?->billingName() ?: ($case->subscription?->client?->company_name ?? 'Pelanggan'),
                ));
                $note = trim(($note ? $note . "\n" : '') . 'Email konfirmasi dikirim ke ' . $data['confirmation_recipient'] . '.');
            } catch (\Throwable $e) {
                Log::warning('Email konfirmasi renewal gagal.', ['case_id' => $case->id, 'error' => $e->getMessage()]);

                return back()->withInput()->with('error', 'Email konfirmasi gagal dikirim. Status belum diubah; periksa pengaturan email lalu coba lagi.');
            }
        }

        $case->moveTo($data['status'], $note, $request->user()->id, false, $path);

        if ($data['status'] === 'tidak_diperpanjang' && $request->boolean('cancel_subscription') && $case->subscription?->isActive()) {
            $case->subscription->update(['status' => 'cancelled']);
            $case->events()->create(['from_status' => $data['status'], 'to_status' => $data['status'], 'note' => 'Langganan di Finance dibatalkan; tidak ada invoice/reminder baru.', 'automatic' => true, 'user_id' => $request->user()->id]);
        }

        return back()->with('success', 'Status renewal diperbarui.');
    }

    public function attachment(RenewalCase $case, int $event)
    {
        $record = $case->events()->whereKey($event)->firstOrFail();
        abort_unless($record->attachment_path && Storage::disk('local')->exists($record->attachment_path), 404);

        return Storage::disk('local')->response($record->attachment_path);
    }

    private function defaultConfirmation(RenewalCase $case): string
    {
        $s = $case->subscription;
        $date = $case->renewal_date->locale('id')->translatedFormat('j F Y');

        return "Terima kasih, pembayaran perpanjangan {$s?->name} telah kami terima.\n\n"
            . "Layanan Anda sudah kami perpanjang untuk periode berikutnya (jatuh tempo sebelumnya {$date}). "
            . "Tidak ada tindakan lain yang perlu dilakukan.\n\n"
            . 'Bila ada pertanyaan, silakan balas email ini.';
    }
}
