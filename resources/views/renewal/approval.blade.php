@extends('layouts.app')
@section('title', 'Periksa Email ' . $log->label())

@php
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
    $done = $log->wasSent() || in_array($log->approval_status, ['approved', 'rejected'], true);
@endphp

@section('content')
    <x-page-header :title="'Email ' . $log->label() . ': ' . ($client?->company_name ?? 'Klien')">
        <x-slot:subtitle>{{ $invoice->subscription?->name }} · {{ $invoice->invoice_number }} · jatuh tempo {{ $invoice->due_date?->locale('id')->translatedFormat('j F Y') }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.approvals.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali</a>
            <a href="{{ route('renewal.invoice-pdf', $invoice) }}" target="_blank"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"><i class='bx bx-file'></i> Lihat PDF invoice</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($done)
        <div class="mb-4 rounded-xl px-4 py-3 text-sm {{ $log->wasRejected() ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-800' }}">
            @if ($log->wasSent())
                Email sudah terkirim ke {{ $log->recipient }}{{ $log->sentAtForDisplay() ? ' pada ' . $log->sentAtForDisplay() : '' }}.
            @elseif ($log->wasRejected())
                Email ini tidak dikirim{{ $log->rejection_reason ? ': ' . $log->rejection_reason : '' }}.
            @else
                Sudah disetujui dan sedang dalam antrean kirim.
            @endif
            @if ($log->approver) (diproses {{ $log->approver->name }}, {{ \App\Support\LocalTime::format($log->approved_at) }}) @endif
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
        <div class="xl:col-span-3">
            <x-card padding="p-0" class="overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-100 bg-slate-50">
                    <p class="text-xs text-slate-500">Pratinjau email (lampiran: {{ $invoice->invoice_number }}.pdf)</p>
                    <p class="text-sm font-semibold text-slate-800">{{ $log->email_subject ?: $defaultSubject }}</p>
                </div>
                @if ($preview)
                    {{-- Dirender dalam iframe sandbox supaya gaya email tidak bercampur dengan halaman. --}}
                    <iframe srcdoc="{{ $preview }}" sandbox class="w-full h-[640px] bg-white" title="Pratinjau email"></iframe>
                @else
                    <p class="p-5 text-sm text-slate-500">Pratinjau tidak bisa dibuat. Teks email tetap bisa diperiksa di form.</p>
                @endif
            </x-card>
        </div>

        <div class="xl:col-span-2 space-y-4">
            @unless ($done)
                <form method="POST" action="{{ route('renewal.approvals.approve', $log) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <x-card padding="p-5" class="space-y-4">
                        <p class="font-semibold text-slate-900">Periksa sebelum kirim</p>
                        <div>
                            <label class="{{ $label }}" for="recipient">Email penerima</label>
                            <input id="recipient" type="email" name="recipient" value="{{ old('recipient', $recipient) }}" required class="{{ $input }}">
                            <label class="mt-2 flex items-start gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="confirm_recipient" value="1" class="mt-0.5 rounded border-slate-300" @checked(old('confirm_recipient'))>
                                Alamat ini sudah benar (milik bagian keuangan/kontak klien).
                            </label>
                        </div>
                        <div>
                            <label class="{{ $label }}" for="subject">Subjek</label>
                            <input id="subject" type="text" name="subject" value="{{ old('subject', $log->email_subject ?: $defaultSubject) }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}" for="intro">Paragraf pembuka</label>
                            <textarea id="intro" name="intro" rows="6" class="{{ $input }}">{{ old('intro', $log->email_intro ?: $defaultIntro) }}</textarea>
                            <p class="mt-1 text-xs text-slate-500">Rincian invoice, periode, dan cara pembayaran tetap mengikuti template.</p>
                        </div>
                    </x-card>

                    @if ($editableInvoice)
                        <x-card padding="p-5" class="space-y-4 mt-4">
                            <div>
                                <p class="font-semibold text-slate-900">Rincian invoice</p>
                                <p class="text-xs text-slate-500 mt-0.5">Ini email pertama yang melampirkan invoice, jadi angka masih bisa disesuaikan. Nomor invoice tetap {{ $invoice->invoice_number }}.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="{{ $label }}" for="unit_price">Harga</label>
                                    <input id="unit_price" type="number" step="1" min="0" name="unit_price" value="{{ old('unit_price', (float) ($firstItem->unit_price ?? $invoice->subtotal ?? $invoice->amount)) }}" class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="{{ $label }}" for="discount">Diskon</label>
                                    <input id="discount" type="number" step="1" min="0" name="discount" value="{{ old('discount', (float) $invoice->discount) }}" class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="{{ $label }}" for="tax">Pajak</label>
                                    <input id="tax" type="number" step="1" min="0" name="tax" value="{{ old('tax', (float) $invoice->tax) }}" class="{{ $input }}">
                                </div>
                            </div>
                            <div>
                                <label class="{{ $label }}" for="notes">Catatan di invoice</label>
                                <textarea id="notes" name="notes" rows="2" class="{{ $input }}">{{ old('notes', $invoice->notes) }}</textarea>
                            </div>
                            <button type="submit" formaction="{{ route('renewal.approvals.invoice', $log) }}" formnovalidate
                                class="w-full min-h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Simpan rincian invoice (belum kirim)</button>
                            <p class="text-xs text-slate-500">Simpan dulu, lalu klik "Lihat PDF invoice" di atas untuk memastikan hasilnya sebelum mengirim.</p>
                        </x-card>
                    @endif

                    <button class="mt-4 w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60" :disabled="busy">
                        <span x-show="!busy">Setujui & kirim ke klien</span><span x-show="busy" x-cloak>Mengirim…</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('renewal.approvals.reject', $log) }}" class="mt-2" x-data="{ open: false }">
                    @csrf
                    <button type="button" @click="open = !open" class="w-full min-h-11 rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100">Jangan kirim email ini</button>
                    <div x-show="open" x-cloak class="mt-2 space-y-2">
                        <input type="text" name="reason" maxlength="255" placeholder="Alasan (mis. klien sudah konfirmasi via WA)" class="{{ $input }}">
                        <button class="w-full min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Simpan: tidak dikirim</button>
                    </div>
                </form>
            @endunless

            <x-card padding="p-5" class="text-sm space-y-2">
                <p class="font-semibold text-slate-900">Ringkasan</p>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Klien</span><span class="text-right">{{ $client?->company_name ?? '–' }}</span></div>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Layanan</span><span class="text-right">{{ $invoice->subscription?->name }}</span></div>
                @if ($invoice->subscription?->website)
                    <div class="flex justify-between gap-3"><span class="text-slate-500">Website</span><span class="text-right">{{ $invoice->subscription->website->domain }}</span></div>
                @endif
                <div class="flex justify-between gap-3"><span class="text-slate-500">Total invoice</span><span class="text-right font-semibold">Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-3"><span class="text-slate-500">Status invoice</span><span class="text-right">{{ $invoice->statusLabel() }}</span></div>
                @if ($client?->whatsapp)
                    <p class="text-xs text-slate-500 pt-2">Klien punya nomor WhatsApp; pesan WhatsApp ikut terkirim setelah disetujui.</p>
                @endif
            </x-card>
        </div>
    </div>
@endsection
