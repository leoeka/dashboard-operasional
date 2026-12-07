@extends('layouts.app')
@section('title', 'Finance')

@section('content')

    <x-page-header title="Finance & Pemasukan">
        <x-slot:subtitle>Rekapitulasi pemasukan dari klien Jasa Pembuatan Website dan Jasa SEO PT. Exito Bali Digital.</x-slot:subtitle>
        <x-slot:actions>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pages.finance.subscriptions.create') }}"
                    class="min-h-11 whitespace-nowrap bg-brand-600 text-white text-sm px-4 py-2 rounded-xl hover:bg-brand-700 transition inline-flex items-center gap-2">
                    <i class='bx bx-plus'></i> Langganan Baru
                </a>
                <a href="{{ route('pages.reports') }}"
                    class="min-h-11 whitespace-nowrap bg-white border border-slate-200 text-slate-700 text-sm px-4 py-2 rounded-xl hover:bg-slate-50 transition inline-flex items-center gap-2">
                    <i class='bx bx-file'></i> Laporan
                </a>
            </div>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <div class="mb-6 px-4 py-3 rounded-md bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 px-4 py-3 rounded-md bg-red-50 text-red-700 text-sm">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 px-4 py-3 rounded-md bg-red-50 text-red-700 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- SUMMARY — the same six numbers on every tab, so the state of the book is
         never more than a glance away regardless of what you are looking at. --}}
    @include('finance.partials.summary', ['summary' => $summary])

    {{-- TABS --}}
    <div class="mb-4 overflow-x-auto">
        <div class="inline-flex gap-1 bg-slate-100 p-1 rounded-xl">
            @foreach ([
                'overview' => ['Ringkasan', 'bx-grid-alt'],
        'subscriptions' => ['Langganan', 'bx-repost'],
        'invoices' => ['Invoice', 'bx-receipt'],
                'reminders' => ['Riwayat Pengingat', 'bx-bell'],
    ] as $key => [$label, $icon])
                <a href="{{ route('pages.finance', ['tab' => $key]) }}"
                    class="min-h-11 text-sm px-4 py-2 rounded-md whitespace-nowrap transition inline-flex items-center gap-2 {{ $tab === $key ? 'bg-white text-slate-800 shadow-sm font-semibold' : 'text-slate-600 hover:text-slate-800' }}">
                    <i class='bx {{ $icon }}'></i> {{ $label }}
                    @if ($key === 'overview') <span class="sr-only">Overview</span> @endif
                    @if ($key === 'reminders') <span class="sr-only">Riwayat Reminder</span> @endif
                </a>
            @endforeach
        </div>
    </div>

    @include('finance.partials.' . $tab)

@endsection
