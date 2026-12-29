@extends('layouts.app')
@section('title', 'Renewal · ' . ($case->subscription?->name ?? ''))

@php
    $s = $case->subscription;
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
@endphp

@section('content')
    <x-page-header :title="($client?->company_name ?? 'Klien') . ' · ' . ($s?->name ?? 'Layanan')">
        <x-slot:subtitle>{{ $s?->serviceLabel() }}{{ $s?->website ? ' · ' . $s->website->domain : '' }} · jatuh tempo {{ $case->renewal_date->locale('id')->translatedFormat('j F Y') }} · Rp {{ number_format((float) $s?->amount, 0, ',', '.') }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.cases.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            {{-- Langkah pipeline --}}
            <x-card padding="p-5">
                <div class="flex flex-wrap gap-2">
                    @foreach ($statuses as $key => $st)
                        <span class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-sm font-semibold {{ $case->status === $key ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500' }}">
                            @if ($case->status === $key)<i class='bx bx-radio-circle-marked'></i>@endif{{ $st['label'] }}
                        </span>
                    @endforeach
                </div>
            </x-card>

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Riwayat</p>
                <ol class="mt-3 space-y-3">
                    @forelse ($case->events as $event)
                        <li class="flex gap-3">
                            <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ $event->automatic ? 'bg-slate-300' : 'bg-brand-500' }}"></span>
                            <div class="min-w-0">
                                <p class="text-sm text-slate-800">
                                    @if ($event->from_status && $event->from_status !== $event->to_status)
                                        {{ $statuses[$event->from_status]['label'] ?? $event->from_status }} → <b>{{ $statuses[$event->to_status]['label'] ?? $event->to_status }}</b>
                                    @elseif (!$event->from_status)
                                        <b>{{ $statuses[$event->to_status]['label'] ?? $event->to_status }}</b>
                                    @else
                                        Catatan
                                    @endif
                                </p>
                                @if ($event->note)<p class="text-sm text-slate-600 whitespace-pre-line">{{ $event->note }}</p>@endif
                                @if ($event->attachment_path)
                                    <a href="{{ route('renewal.cases.attachment', [$case, $event->id]) }}" target="_blank" class="text-xs font-semibold text-brand-600"><i class='bx bx-paperclip'></i> Lihat bukti</a>
                                @endif
                                <p class="text-xs text-slate-400">{{ \App\Support\LocalTime::format($event->created_at) }} · {{ $event->automatic ? 'otomatis' : ($event->user?->name ?? '–') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </x-card>
        </div>

        <div class="space-y-4">
            <form method="POST" action="{{ route('renewal.cases.update', $case) }}" enctype="multipart/form-data"
                x-data="{ status: @js(old('status', $case->status)), confirm: {{ old('send_confirmation') ? 'true' : 'false' }} }">
                @csrf @method('PUT')
                <x-card padding="p-5" class="space-y-4">
                    <p class="font-semibold text-slate-900">Perbarui status</p>
                    <div>
                        <label class="{{ $label }}" for="status">Status</label>
                        <select id="status" name="status" x-model="status" class="{{ $input }}">
                            @foreach ($statuses as $key => $st)
                                <option value="{{ $key }}">{{ $st['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="note">Catatan</label>
                        <textarea id="note" name="note" rows="3" class="{{ $input }}" placeholder="mis. sudah ditelepon, klien minta invoice ulang">{{ old('note') }}</textarea>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="attachment">Bukti (opsional)</label>
                        <input id="attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-sm">
                        <p class="mt-1 text-xs text-slate-500">Bukti transfer, screenshot chat, dll. Maks 5 MB.</p>
                    </div>
                    <label x-show="status === 'tidak_diperpanjang'" x-cloak class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="cancel_subscription" value="1" class="mt-0.5 rounded border-slate-300">
                        Batalkan juga langganannya di Finance (tidak ada invoice/reminder lagi).
                    </label>

                    <div x-show="status === 'lunas' || status === 'diperpanjang'" x-cloak class="rounded-xl bg-slate-50 p-3 space-y-3">
                        <label class="flex items-start gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="send_confirmation" value="1" x-model="confirm" class="mt-0.5 rounded border-slate-300">
                            Kirim email konfirmasi ke klien
                        </label>
                        <div x-show="confirm" x-cloak class="space-y-3">
                            <input type="email" name="confirmation_recipient" value="{{ old('confirmation_recipient', $client?->billingEmail()) }}" class="{{ $input }}" placeholder="email klien">
                            <input type="text" name="confirmation_subject" value="{{ old('confirmation_subject', $confirmationSubject) }}" class="{{ $input }}">
                            <textarea name="confirmation_body" rows="7" class="{{ $input }}">{{ old('confirmation_body', $confirmationBody) }}</textarea>
                            <p class="text-xs text-slate-500">Periksa teksnya; email terkirim saat tombol Simpan ditekan.</p>
                        </div>
                    </div>

                    <button class="w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
                </x-card>
            </form>

            <x-card padding="p-5" class="text-sm space-y-2">
                <p class="font-semibold text-slate-900">Invoice</p>
                @if ($case->invoice)
                    <div class="flex justify-between"><span class="text-slate-500">Nomor</span><span>{{ $case->invoice->invoice_number }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Status</span><span>{{ $case->invoice->statusLabel() }}</span></div>
                    <a href="{{ route('pages.finance.invoices.show', $case->invoice) }}" class="inline-block text-sm font-semibold text-brand-600">Buka di Finance →</a>
                @else
                    <p class="text-slate-500">Invoice terbit otomatis pada hari reminder pertama.</p>
                @endif
                @if ($s?->website)
                    <a href="{{ route('renewal.websites.show', $s->website) }}" class="block text-sm font-semibold text-brand-600 pt-2">Lihat website {{ $s->website->domain }} →</a>
                @endif
            </x-card>
        </div>
    </div>
@endsection
