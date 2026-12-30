{{-- Dua tampilan di tab Email pengingat: antrean yang menunggu persetujuan admin dan riwayat pengiriman. --}}
@php($emailView = $emailView ?? 'awaiting')
<div class="mb-4 inline-flex rounded-xl border border-slate-300 bg-white p-0.5">
    <a href="{{ route('renewal.approvals.index') }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $emailView === 'awaiting' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Perlu persetujuan</a>
    <a href="{{ route('pages.finance', ['tab' => 'reminders']) }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $emailView === 'history' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Riwayat pengiriman</a>
</div>
