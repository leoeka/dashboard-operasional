@extends('layouts.app')
@section('title', 'Maintenance Website')

@php
    $select = 'min-h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm';
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm';
@endphp

@section('content')
    <x-page-header title="Website & Maintenance">
        <x-slot:subtitle>Daftar tugas dari jadwal berkala dan pekerjaan yang dicatat manual. Semua perubahan status tercatat.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.maintenance.export', request()->query()) }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"><i class='bx bx-download'></i> Ekspor CSV</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            <form method="GET" class="flex flex-wrap gap-2">
                <select name="show" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="" @selected(!request('show'))>Semua</option>
                    <option value="open" @selected(request('show') === 'open')>Belum selesai</option>
                    <option value="overdue" @selected(request('show') === 'overdue')>Terlambat</option>
                </select>
                <select name="website" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua website</option>
                    @foreach ($websites as $w)
                        <option value="{{ $w->id }}" @selected((string) request('website') === (string) $w->id)>{{ $w->domain }}</option>
                    @endforeach
                </select>
                <select name="status" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach (config('renewal.maintenance_statuses') as $key => $s)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $s['label'] }}</option>
                    @endforeach
                </select>
                <select name="type" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach (config('renewal.maintenance_types') as $key => $text)
                        <option value="{{ $key }}" @selected(request('type') === $key)>{{ $text }}</option>
                    @endforeach
                </select>
                <select name="assignee" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua PIC</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) request('assignee') === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-1">
                    <span class="text-sm font-semibold text-slate-700">Tanggal pekerjaan</span>
                    <label class="sr-only" for="filter-from">Dari tanggal</label>
                    <input id="filter-from" type="date" name="from" value="{{ request('from') }}" class="min-h-9 rounded-lg border-0 bg-slate-50 px-2 text-sm">
                    <span class="text-sm text-slate-500">s.d.</span>
                    <label class="sr-only" for="filter-to">Sampai tanggal</label>
                    <input id="filter-to" type="date" name="to" value="{{ request('to') }}" class="min-h-9 rounded-lg border-0 bg-slate-50 px-2 text-sm">
                    <button class="min-h-9 rounded-lg bg-slate-800 px-3 text-sm font-semibold text-white">Terapkan</button>
                    @if (request('from') || request('to'))
                        <a href="{{ route('renewal.maintenance', request()->except(['from', 'to', 'page'])) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-700">Hapus</a>
                    @endif
                </div>
            </form>

            @if ($logs->isEmpty())
                <x-card><x-empty-state icon="bx-wrench" title="Tidak ada pekerjaan" description="Buat jadwal berkala di halaman website klien, atau catat pekerjaan manual di samping." /></x-card>
            @else
                <x-card padding="p-0" class="overflow-hidden">
                    <ul class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <li>
                                <a href="{{ route('renewal.maintenance.show', $log) }}" class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-3 hover:bg-slate-50">
                                    <div class="shrink-0 w-24 text-sm font-bold text-slate-900">{{ $log->due_on?->locale('id')->translatedFormat('j M Y') ?? '–' }}</div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-slate-900">{{ $log->title }}</p>
                                        <p class="text-sm text-slate-600">{{ $log->website?->domain }} · {{ $log->typeLabel() }} · PIC {{ $log->assignee?->name ?? '–' }}</p>
                                    </div>
                                    <x-badge :color="$log->isOverdue() ? 'red' : $log->statusColor()" class="shrink-0 self-start sm:self-center">{{ $log->isOverdue() ? 'Terlambat · ' . $log->statusLabel() : $log->statusLabel() }}</x-badge>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
                <div>{{ $logs->links() }}</div>
            @endif
        </div>

        <x-card padding="p-5" class="h-fit">
            <p class="font-semibold text-slate-900">Catat pekerjaan manual</p>
            <p class="text-sm text-slate-500 mt-0.5">Untuk pekerjaan di luar jadwal, mis. perbaikan error atau permintaan klien.</p>
            <form method="POST" action="{{ route('renewal.maintenance.store') }}" class="mt-4 space-y-2">
                @csrf
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-website">Website</label>
                <select id="m-website" name="client_website_id" required class="{{ $input }}">
                    <option value="">-- Website --</option>
                    @foreach ($websites as $w)
                        <option value="{{ $w->id }}" @selected((string) old('client_website_id', request('website')) === (string) $w->id)>{{ $w->domain }}</option>
                    @endforeach
                </select>
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-type">Jenis pekerjaan</label>
                <select id="m-type" name="type" class="{{ $input }}">
                    @foreach (config('renewal.maintenance_types') as $key => $text)
                        <option value="{{ $key }}" @selected(old('type', 'other') === $key)>{{ $text }}</option>
                    @endforeach
                </select>
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-title">Judul</label>
                <input id="m-title" type="text" name="title" required value="{{ old('title') }}" placeholder="mis. Perbaiki form kontak error" class="{{ $input }}">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-date">Tanggal pekerjaan</label>
                <input id="m-date" type="date" name="due_on" value="{{ old('due_on', now(config('finance.timezone'))->toDateString()) }}" class="{{ $input }}">
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-status">Status</label>
                <select id="m-status" name="status" class="{{ $input }}">
                    @foreach (config('renewal.maintenance_statuses') as $key => $s)
                        <option value="{{ $key }}" @selected(old('status', 'done') === $key)>{{ $s['label'] }}</option>
                    @endforeach
                </select>
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-pic">PIC (yang mengerjakan)</label>
                <select id="m-pic" name="assignee_id" class="{{ $input }}">
                    <option value="">PIC: belum ditentukan</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) old('assignee_id', auth()->id()) === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-desc">Apa yang dikerjakan</label>
                <textarea id="m-desc" name="description" rows="2" placeholder="Apa yang dikerjakan" class="{{ $input }}">{{ old('description') }}</textarea>
                <label class="block text-xs font-semibold text-slate-600 mb-1" for="m-result">Hasil / catatan</label>
                <textarea id="m-result" name="result" rows="2" placeholder="Hasil / catatan" class="{{ $input }}">{{ old('result') }}</textarea>
                <button class="w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
            </form>
        </x-card>
    </div>
@endsection
