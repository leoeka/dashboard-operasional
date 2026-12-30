@extends('layouts.app')
@section('title', 'Uptime & SSL')

@section('content')
    <x-page-header title="Website & Maintenance">
        <x-slot:subtitle>Website dicek setiap {{ config('renewal.uptime.interval_minutes') }} menit; dianggap down setelah gagal {{ config('renewal.uptime.failures_before_alert') }}× berturut-turut. SSL dicek setiap pagi.</x-slot:subtitle>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <x-card padding="p-0" class="xl:col-span-2 overflow-hidden">
            @if ($websites->isEmpty())
                <x-empty-state icon="bx-pulse" title="Belum ada website dipantau" description="Tambahkan website klien dan centang 'Pantau uptime & SSL'." />
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($websites as $website)
                        @php($badge = $website->uptimeBadge())
                        @php($ssl = $website->sslDaysLeft())
                        <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('renewal.websites.show', $website) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $website->domain }}</a>
                                <p class="text-sm text-slate-500">{{ $website->client?->company_name }}
                                    @if ($website->last_checked_at) · dicek {{ \App\Support\LocalTime::format($website->last_checked_at, 'H.i') }} @endif
                                    @if ($website->last_response_ms) · {{ $website->last_response_ms }} ms @endif
                                </p>
                                @if ($website->last_check_error)<p class="text-xs text-amber-700">{{ $website->last_check_error }}</p>@endif
                            </div>
                            <div class="shrink-0 flex items-center gap-2">
                                @if ($ssl !== null)
                                    <x-badge :color="$ssl < 0 || $ssl <= 7 ? 'red' : ($ssl <= 30 ? 'amber' : 'slate')">SSL {{ $ssl < 0 ? 'kedaluwarsa' : $ssl . ' hari' }}</x-badge>
                                @elseif ($website->ssl_error)
                                    <x-badge color="amber">SSL ?</x-badge>
                                @endif
                                <x-badge :color="$badge['color']">{{ $badge['label'] }}</x-badge>
                                <form method="POST" action="{{ route('renewal.websites.check', $website) }}">@csrf
                                    <button class="min-h-9 px-3 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Cek</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card padding="p-5" class="h-fit">
            <p class="font-semibold text-slate-900">Riwayat gangguan</p>
            @forelse ($incidents as $incident)
                <div class="mt-3 text-sm">
                    <p class="text-slate-800"><b>{{ $incident->website?->domain }}</b> · {{ $incident->reason }}</p>
                    <p class="text-xs text-slate-500">{{ \App\Support\LocalTime::format($incident->started_at, 'd M H.i') }} · {{ $incident->resolved_at ? 'down ' . $incident->durationLabel() : 'masih berlangsung' }}</p>
                </div>
            @empty
                <p class="mt-3 text-sm text-slate-500">Belum ada gangguan tercatat.</p>
            @endforelse
            <p class="mt-4 text-xs text-slate-500">"Gagal dicek" berarti satu pemeriksaan gagal dan akan diulang; status baru menjadi "Down" bila gagal lagi. Bila semua website gagal bersamaan, yang bermasalah kemungkinan server dashboard, jadi tidak dianggap down.</p>
        </x-card>
    </div>
@endsection
