@extends('layouts.app')
@section('title', 'Persetujuan Email · Renewal')

@section('content')
    <x-page-header title="Persetujuan email ke klien">
        <x-slot:subtitle>Reminder perpanjangan dan invoice disiapkan sistem sesuai jadwal. Tidak ada yang terkirim ke klien sebelum admin memeriksa dan menekan Kirim.</x-slot:subtitle>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    <div class="mb-4 inline-flex rounded-xl border border-slate-300 bg-white p-0.5">
        <a href="{{ route('renewal.approvals.index') }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $show === 'awaiting' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Menunggu</a>
        <a href="{{ route('renewal.approvals.index', ['show' => 'done']) }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $show === 'done' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Sudah diproses</a>
    </div>

    @if ($logs->isEmpty())
        <x-card>
            <x-empty-state icon="bx-envelope" :title="$show === 'awaiting' ? 'Tidak ada email yang menunggu' : 'Belum ada riwayat'"
                description="Email muncul di sini pada hari jadwal reminder (mis. H-30, H-14, H-7, H-3) setelah proses Finance pukul 09.00 WITA." />
        </x-card>
    @else
        <div class="space-y-3">
            @foreach ($logs as $log)
                @php($invoice = $log->invoice)
                @php($client = $invoice?->billableClient())
                <a href="{{ route('renewal.approvals.show', $log) }}" class="block">
                    <x-card padding="p-5" class="hover:border-brand-300 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <x-badge color="amber" class="shrink-0 self-start">{{ $log->label() }}</x-badge>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900">{{ $client?->company_name ?? 'Klien' }} · {{ $log->subscription?->name ?? $invoice?->invoice_number }}</p>
                                <p class="text-sm text-slate-600">
                                    {{ $invoice?->invoice_number }} · Rp {{ number_format((float) $invoice?->amount, 0, ',', '.') }}
                                    · jatuh tempo {{ $invoice?->due_date?->locale('id')->translatedFormat('j M Y') }}
                                    @if ($log->subscription?->website) · {{ $log->subscription->website->domain }} @endif
                                </p>
                                <p class="text-xs text-slate-500 mt-0.5">Ke: {{ $log->recipient ?: ($client?->billingEmail() ?: 'email klien belum ada') }}</p>
                            </div>
                            <div class="shrink-0 text-sm">
                                @if ($log->wasSent())
                                    <x-badge color="emerald">Terkirim</x-badge>
                                @elseif ($log->approval_status === 'approved')
                                    <x-badge color="blue">Disetujui · antre kirim</x-badge>
                                @elseif ($log->wasRejected())
                                    <x-badge>Tidak dikirim</x-badge>
                                @else
                                    <span class="font-semibold text-brand-600">Periksa & kirim →</span>
                                @endif
                                @if ($log->approver)
                                    <p class="text-xs text-slate-500 mt-1">oleh {{ $log->approver->name }}</p>
                                @endif
                            </div>
                        </div>
                    </x-card>
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
