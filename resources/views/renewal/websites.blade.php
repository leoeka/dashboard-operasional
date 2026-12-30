@extends('layouts.app')
@section('title', 'Website Klien')

@php($labels = \App\Models\FinanceSubscription::SERVICE_LABELS)

@section('content')
    <x-page-header title="Website & Maintenance">
        <x-slot:subtitle>Domain, hosting, SSL, dan jadwal maintenance tiap website klien. Tagihan perpanjangannya ada di menu Finance.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.websites.create') }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-plus text-lg' aria-hidden="true"></i> Tambah website
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
        @foreach ([
            ['Website down', $stats['incidents'], route('renewal.uptime'), 'red'],
            ['Maintenance terlambat', $stats['overdue_maintenance'], route('renewal.maintenance', ['show' => 'overdue']), 'amber'],
            ['SSL habis ≤ 30 hari', $stats['ssl_soon'], route('renewal.uptime'), 'amber'],
        ] as [$name, $value, $link, $tone])
            <a href="{{ $link }}" class="rounded-2xl border px-4 py-3 transition hover:shadow-sm {{ $value ? ($tone === 'red' ? 'bg-red-50 border-red-200' : 'bg-amber-50 border-amber-200') : 'bg-white border-slate-200' }}">
                <p class="text-2xl font-bold {{ $value ? ($tone === 'red' ? 'text-red-700' : 'text-amber-700') : 'text-slate-900' }}">{{ $value }}</p>
                <p class="text-sm text-slate-600">{{ $name }}</p>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari domain atau klien…" class="flex-1 min-w-48 min-h-10 rounded-xl border border-slate-300 px-3 text-sm">
        <select name="client" class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm" onchange="this.form.submit()">
            <option value="">Semua klien</option>
            @foreach ($clients as $client)
                <option value="{{ $client->id }}" @selected((string) request('client') === (string) $client->id)>{{ $client->company_name }}</option>
            @endforeach
        </select>
        <button class="min-h-10 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700">Cari</button>
    </form>

    @if ($websites->isEmpty())
        <x-card>
            <x-empty-state icon="bx-globe" title="Belum ada website klien"
                description="Tambahkan website klien, lalu catat domain, hosting, SSL, dan maintenance-nya. Setiap layanan punya tanggal jatuh tempo sendiri.">
                <a href="{{ route('renewal.websites.create') }}" class="mt-4 inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700">Tambah website</a>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach ($websites as $website)
                @php($badge = $website->uptimeBadge())
                <a href="{{ route('renewal.websites.show', $website) }}" class="block">
                    <x-card padding="p-5" class="h-full hover:border-brand-300 transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 truncate">{{ $website->domain }}</p>
                                <p class="text-sm text-slate-500">{{ $website->client?->company_name }}</p>
                            </div>
                            <x-badge :color="$badge['color']" class="shrink-0">{{ $badge['label'] }}</x-badge>
                        </div>
                        <div class="mt-3 space-y-1.5">
                            @forelse ($website->subscriptions as $sub)
                                @php($d = $cycle->daysUntil($sub->next_renewal_date))
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="text-slate-700"><b>{{ $labels[$sub->service_type] ?? $sub->service_type }}</b>{{ $sub->provider ? ' · ' . $sub->provider : '' }}</span>
                                    <span class="{{ $d <= 7 ? 'text-red-600 font-semibold' : ($d <= 30 ? 'text-amber-700' : 'text-slate-500') }}">
                                        {{ $sub->next_renewal_date->locale('id')->translatedFormat('j M Y') }}
                                    </span>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Belum ada layanan tercatat.</p>
                            @endforelse
                        </div>
                    </x-card>
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $websites->links() }}</div>
    @endif
@endsection
