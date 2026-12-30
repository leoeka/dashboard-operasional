@extends('layouts.app')
@section('title', 'Pipeline Perpanjangan · Finance')

@php
    $labels = \App\Models\FinanceSubscription::SERVICE_LABELS;
    $select = 'min-h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm';
@endphp

@section('content')
    <x-page-header title="Finance & Pemasukan">
        <x-slot:subtitle>Status tiap perpanjangan: siapa yang perlu dihubungi, sudah dikirimi penawaran, menunggu pembayaran, atau sudah diperpanjang.</x-slot:subtitle>
    </x-page-header>

    @include('instagram._flash')
    @include('finance.partials._tabs')

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($statuses as $key => $s)
            <a href="{{ route('renewal.cases.index', ['status' => $key]) }}"
                class="inline-flex items-center gap-2 min-h-10 px-3 rounded-xl border text-sm font-semibold {{ $status === $key ? 'bg-slate-800 text-white border-slate-800' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                {{ $s['label'] }} <span class="text-xs opacity-70">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
        <a href="{{ route('renewal.cases.index', $status ? [] : ['show' => $open ? 'all' : null]) }}" class="inline-flex items-center min-h-10 px-3 text-sm font-semibold text-brand-600">
            {{ $status ? 'Reset filter' : ($open ? 'Tampilkan yang sudah selesai' : 'Sembunyikan yang selesai') }}
        </a>
    </div>

    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <select name="type" class="{{ $select }}" onchange="this.form.submit()">
            <option value="">Semua layanan</option>
            @foreach ($labels as $key => $text)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $text }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Klien / domain / layanan…" class="{{ $select }} flex-1 min-w-48">
        <button class="{{ $select }} font-semibold text-slate-700">Cari</button>
    </form>

    @if ($cases->isEmpty())
        <x-card>
            <x-empty-state icon="bx-git-branch" title="Belum ada data di pipeline"
                description="Layanan yang jatuh tempo dalam 60 hari masuk otomatis setiap pagi." />
        </x-card>
    @else
        <x-card padding="p-0" class="overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @foreach ($cases as $case)
                    @php($s = $case->subscription)
                    <li>
                        <a href="{{ route('renewal.cases.show', $case) }}" class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-3 hover:bg-slate-50">
                            <div class="shrink-0 w-24">
                                <p class="text-sm font-bold text-slate-900">{{ $case->renewal_date->locale('id')->translatedFormat('j M Y') }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-slate-900">{{ $s?->client?->company_name ?? '–' }}</p>
                                <p class="text-sm text-slate-600">{{ $labels[$s?->service_type] ?? $s?->service_type }} · {{ $s?->name }}{{ $s?->website ? ' · ' . $s->website->domain : '' }}</p>
                            </div>
                            <div class="shrink-0 sm:text-right">
                                <x-badge :color="$case->statusColor()">{{ $case->statusLabel() }}</x-badge>
                                @if ($case->status_changed_at)
                                    <p class="text-xs text-slate-500 mt-1">sejak {{ \App\Support\LocalTime::format($case->status_changed_at, 'd M') }}</p>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>
        <div class="mt-4">{{ $cases->links() }}</div>
    @endif
@endsection
