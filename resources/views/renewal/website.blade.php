@extends('layouts.app')
@section('title', $website->domain)

@php
    $labels = \App\Models\FinanceSubscription::SERVICE_LABELS;
    $badge = $website->uptimeBadge();
    $sslDays = $website->sslDaysLeft();
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-brand-500';
    $btn = 'inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition';
@endphp

@section('content')
    <x-page-header :title="$website->domain">
        <x-slot:subtitle>{{ $website->client?->company_name }}{{ $website->project ? ' · ' . $website->project->name : '' }}{{ $website->status === 'inactive' ? ' · tidak aktif' : '' }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.websites.index') }}" class="{{ $btn }}">Semua website</a>
            <a href="{{ $website->url }}" target="_blank" rel="noopener" class="{{ $btn }}"><i class='bx bx-link-external'></i> Buka</a>
            <a href="{{ route('renewal.websites.edit', $website) }}" class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition"><i class='bx bx-edit-alt'></i> Edit</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            {{-- Layanan & jatuh tempo (REN-01) --}}
            <x-card padding="p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">Layanan & jatuh tempo</p>
                        <p class="text-sm text-slate-500">Masing-masing punya tanggal renewal sendiri; invoice & reminder dikelola Finance.</p>
                    </div>
                    <a href="{{ route('pages.finance.subscriptions.create', ['website' => $website->id]) }}" class="{{ $btn }} shrink-0"><i class='bx bx-plus'></i> Tambah layanan</a>
                </div>
                <div class="mt-4 rounded-xl border border-slate-200 divide-y divide-slate-100">
                    @forelse ($website->subscriptions as $sub)
                        @php($d = $cycle->daysUntil($sub->next_renewal_date))
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 px-4 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-900"><b>{{ $labels[$sub->service_type] ?? $sub->service_type }}</b> · {{ $sub->name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ $sub->provider ?: 'Provider belum diisi' }} · mulai {{ $sub->start_date->locale('id')->translatedFormat('j M Y') }}
                                    · Rp {{ number_format((float) $sub->amount, 0, ',', '.') }} / {{ $sub->isYearly() ? 'tahun' : 'bulan' }}
                                    @if ($sub->status !== 'active') · <span class="text-amber-700">{{ $sub->status }}</span> @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <div class="text-right">
                                    <p class="text-sm font-semibold {{ $sub->status === 'active' && $d <= 7 ? 'text-red-600' : 'text-slate-900' }}">{{ $sub->next_renewal_date->locale('id')->translatedFormat('j M Y') }}</p>
                                    @if ($sub->status === 'active')<p class="text-xs text-slate-500">{{ $d < 0 ? abs($d) . ' hari lewat' : $d . ' hari lagi' }}</p>@endif
                                </div>
                                <a href="{{ route('pages.finance.subscriptions.edit', $sub) }}" class="text-sm font-semibold text-brand-600">Edit</a>
                            </div>
                        </div>
                    @empty
                        <p class="px-4 py-3 text-sm text-slate-500">Belum ada layanan. Tambahkan domain, hosting, SSL, atau maintenance.</p>
                    @endforelse
                </div>
            </x-card>

            {{-- Jadwal maintenance (REN-06) --}}
            <x-card padding="p-5" x-data="{ adding: false }">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">Jadwal maintenance berkala</p>
                        <p class="text-sm text-slate-500">Tugas dibuat otomatis {{ config('renewal.maintenance_lead_days') }} hari sebelum jatuh tempo. Tidak ada update yang dijalankan otomatis di website.</p>
                    </div>
                    <button type="button" @click="adding = !adding" class="{{ $btn }} shrink-0"><i class='bx bx-plus'></i> Jadwal</button>
                </div>

                <form x-show="adding" x-cloak method="POST" action="{{ route('renewal.websites.tasks.store', $website) }}" class="mt-4 rounded-xl bg-slate-50 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <select name="type" class="{{ $input }}" required>
                        @foreach (config('renewal.maintenance_types') as $key => $text)
                            <option value="{{ $key }}">{{ $text }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="title" required placeholder="Judul, mis. Backup penuh + database" class="{{ $input }}">
                    <select name="frequency" class="{{ $input }}" required>
                        @foreach (config('renewal.maintenance_frequencies') as $key => $text)
                            <option value="{{ $key }}" @selected($key === 'monthly')>{{ $text }}</option>
                        @endforeach
                    </select>
                    <div>
                        <input type="date" name="next_due_on" required value="{{ now(config('finance.timezone'))->addDays(7)->toDateString() }}" class="{{ $input }}">
                        <p class="text-xs text-slate-500 mt-1">Jatuh tempo pertama</p>
                    </div>
                    <select name="assignee_id" class="{{ $input }}">
                        <option value="">PIC: belum ditentukan</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="notes" placeholder="Catatan / langkah kerja (opsional)" class="{{ $input }}">
                    <button class="sm:col-span-2 min-h-10 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan jadwal</button>
                </form>

                <div class="mt-4 space-y-2">
                    @forelse ($website->maintenanceTasks as $task)
                        <div class="rounded-xl border border-slate-200 px-4 py-3" x-data="{ edit: false }">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold {{ $task->active ? 'text-slate-900' : 'text-slate-400 line-through' }}">{{ $task->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $task->typeLabel() }} · {{ $task->frequencyLabel() }} · berikutnya {{ $task->next_due_on->locale('id')->translatedFormat('j M Y') }} · PIC {{ $task->assignee?->name ?? '–' }}</p>
                                </div>
                                <button type="button" @click="edit = !edit" class="text-sm font-semibold text-brand-600 shrink-0">Ubah</button>
                            </div>
                            <form x-show="edit" x-cloak method="POST" action="{{ route('renewal.websites.tasks.update', [$website, $task]) }}" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @csrf @method('PUT')
                                <select name="type" class="{{ $input }}">
                                    @foreach (config('renewal.maintenance_types') as $key => $text)
                                        <option value="{{ $key }}" @selected($task->type === $key)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="title" value="{{ $task->title }}" required class="{{ $input }}">
                                <select name="frequency" class="{{ $input }}">
                                    @foreach (config('renewal.maintenance_frequencies') as $key => $text)
                                        <option value="{{ $key }}" @selected($task->frequency === $key)>{{ $text }}</option>
                                    @endforeach
                                </select>
                                <input type="date" name="next_due_on" value="{{ $task->next_due_on->toDateString() }}" required class="{{ $input }}">
                                <select name="assignee_id" class="{{ $input }}">
                                    <option value="">PIC: belum ditentukan</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" @selected($task->assignee_id === $user->id)>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="notes" value="{{ $task->notes }}" class="{{ $input }}">
                                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="active" value="1" @checked($task->active) class="rounded border-slate-300"> Aktif</label>
                                <div class="flex gap-2 sm:justify-end">
                                    <button class="min-h-10 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white">Simpan</button>
                                    <button form="del-task-{{ $task->id }}" class="min-h-10 rounded-xl px-3 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                </div>
                            </form>
                            <form id="del-task-{{ $task->id }}" method="POST" action="{{ route('renewal.websites.tasks.destroy', [$website, $task]) }}" onsubmit="return confirm('Hapus jadwal ini?')">@csrf @method('DELETE')</form>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada jadwal. Contoh: backup mingguan, update plugin bulanan, security review 3 bulanan.</p>
                    @endforelse
                </div>
            </x-card>

            {{-- Riwayat pekerjaan (REN-08) --}}
            <x-card padding="p-5">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Pekerjaan maintenance terbaru</p>
                    <a href="{{ route('renewal.maintenance', ['website' => $website->id]) }}" class="text-sm font-semibold text-brand-600">Semua riwayat →</a>
                </div>
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse ($recentLogs as $log)
                        <a href="{{ route('renewal.maintenance.show', $log) }}" class="flex items-center justify-between gap-3 py-2.5 hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-800">{{ $log->title }}</p>
                                <p class="text-xs text-slate-500">{{ $log->due_on?->locale('id')->translatedFormat('j M Y') ?? 'tanpa tanggal' }} · {{ $log->assignee?->name ?? 'PIC –' }}</p>
                            </div>
                            <x-badge :color="$log->isOverdue() ? 'red' : $log->statusColor()" class="shrink-0">{{ $log->isOverdue() ? 'Terlambat' : $log->statusLabel() }}</x-badge>
                        </a>
                    @empty
                        <p class="text-sm text-slate-500 py-2">Belum ada pekerjaan tercatat.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <div class="space-y-4">
            <x-card padding="p-5" class="space-y-3">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Uptime</p>
                    <x-badge :color="$badge['color']">{{ $badge['label'] }}</x-badge>
                </div>
                @if ($website->last_checked_at)
                    <p class="text-sm text-slate-600">Dicek {{ \App\Support\LocalTime::format($website->last_checked_at) }}{{ $website->last_response_ms ? ' · ' . $website->last_response_ms . ' ms' : '' }}{{ $website->last_http_code ? ' · HTTP ' . $website->last_http_code : '' }}</p>
                @endif
                @if ($website->last_check_error)
                    <p class="text-sm text-amber-700">{{ $website->last_check_error }}</p>
                @endif
                <form method="POST" action="{{ route('renewal.websites.check', $website) }}">@csrf
                    <button class="w-full min-h-10 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cek sekarang</button>
                </form>
                <div class="pt-2 border-t border-slate-100">
                    <p class="text-sm font-semibold text-slate-800">SSL</p>
                    @if ($website->ssl_expires_at)
                        <p class="text-sm {{ $sslDays !== null && $sslDays <= 14 ? 'text-red-600 font-semibold' : 'text-slate-600' }}">
                            Berlaku sampai {{ \App\Support\LocalTime::format($website->ssl_expires_at, 'd M Y') }} ({{ $sslDays < 0 ? 'sudah lewat' : $sslDays . ' hari lagi' }})
                        </p>
                        @if ($website->ssl_issuer)<p class="text-xs text-slate-500">{{ $website->ssl_issuer }}</p>@endif
                    @elseif ($website->ssl_error)
                        <p class="text-sm text-amber-700">{{ $website->ssl_error }}</p>
                    @else
                        <p class="text-sm text-slate-500">Dicek otomatis setiap pagi.</p>
                    @endif
                </div>
                @if ($website->incidents->isNotEmpty())
                    <div class="pt-2 border-t border-slate-100">
                        <p class="text-sm font-semibold text-slate-800">Gangguan terakhir</p>
                        @foreach ($website->incidents as $incident)
                            <p class="text-xs text-slate-600 mt-1">{{ \App\Support\LocalTime::format($incident->started_at, 'd M H.i') }} · {{ $incident->reason }} · {{ $incident->resolved_at ? $incident->durationLabel() : 'masih berlangsung' }}</p>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card padding="p-5" class="text-sm space-y-2">
                <p class="font-semibold text-slate-900">Kontak & catatan</p>
                <p class="text-slate-700">{{ $website->contact_name ?: 'Kontak belum diisi' }}</p>
                @if ($website->contact_email)<p class="text-slate-600">{{ $website->contact_email }}</p>@endif
                @if ($website->contact_phone)<p class="text-slate-600">{{ $website->contact_phone }}</p>@endif
                @if ($website->notes)<p class="text-slate-600 whitespace-pre-line pt-2 border-t border-slate-100">{{ $website->notes }}</p>@endif
            </x-card>

            <form method="POST" action="{{ route('renewal.websites.destroy', $website) }}" x-data="{ open: false }">
                @csrf @method('DELETE')
                <button type="button" @click="open = !open" class="w-full min-h-11 rounded-xl px-4 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus website</button>
                <div x-show="open" x-cloak class="mt-2 space-y-2">
                    <input type="text" name="confirm_domain" placeholder="Ketik {{ $website->domain }}" class="{{ $input }}">
                    <button class="w-full min-h-10 rounded-xl border border-red-300 px-4 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus permanen</button>
                    <p class="text-xs text-slate-500">Jadwal & riwayat maintenance website ini ikut terhapus. Layanan di Finance tetap ada.</p>
                </div>
            </form>
        </div>
    </div>
@endsection
