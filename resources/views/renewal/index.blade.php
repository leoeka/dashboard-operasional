@extends('layouts.app')
@section('title', 'Renewal & Maintenance')

@php
    $tz = config('finance.timezone');
    $statuses = \App\Models\RenewalCase::statuses();
    $labels = \App\Models\FinanceSubscription::SERVICE_LABELS;
    $rupiah = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $dayTone = fn (int $d) => $d < 0 ? 'red' : ($d <= 3 ? 'red' : ($d <= 14 ? 'amber' : 'slate'));
    $dayLabel = fn (int $d) => $d < 0 ? abs($d) . ' hari lewat' : ($d === 0 ? 'Hari ini' : ($d === 1 ? 'Besok' : $d . ' hari lagi'));
    $select = 'min-h-10 rounded-xl border border-slate-300 bg-white px-3 text-sm';
@endphp

@section('content')
    <x-page-header title="Renewal & Maintenance">
        <x-slot:subtitle>Domain, hosting, SSL, dan maintenance website klien: jatuh tempo, persetujuan email ke klien, dan pemantauan website. Zona waktu {{ $tz }} (WITA).</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.websites.create') }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-plus text-lg' aria-hidden="true"></i> Website klien
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    {{-- Hal yang perlu perhatian --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        @foreach ([
            ['Email menunggu persetujuan', $stats['approvals'], route('renewal.approvals.index'), 'amber'],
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

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="view" value="{{ $view }}">
                {{-- Sebelum tombol: tombol yang diklik (lebih akhir) menimpa nilai ini. --}}
                <input type="hidden" name="days" value="{{ $days }}">
                <div class="inline-flex rounded-xl border border-slate-300 bg-white p-0.5">
                    @foreach ($windows as $w)
                        <button name="days" value="{{ $w }}" class="min-h-9 px-3 rounded-lg text-sm font-semibold {{ $days === $w ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">{{ $w }} hari</button>
                    @endforeach
                </div>
                <select name="type" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua layanan</option>
                    @foreach ($labels as $key => $text)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $text }}</option>
                    @endforeach
                </select>
                <select name="status" class="{{ $select }}" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $key => $s)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $s['label'] }}</option>
                    @endforeach
                </select>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Klien / domain…" class="{{ $select }} flex-1 min-w-40">
                <div class="inline-flex rounded-xl border border-slate-300 bg-white p-0.5 ml-auto">
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'list']) }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $view === 'list' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Daftar</a>
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'calendar']) }}" class="min-h-9 px-3 inline-flex items-center rounded-lg text-sm font-semibold {{ $view === 'calendar' ? 'bg-slate-800 text-white' : 'text-slate-600' }}">Kalender</a>
                </div>
            </form>

            @if ($view === 'calendar')
                @include('renewal.partials.calendar', ['month' => $month, 'calendar' => $calendar, 'labels' => $labels])
            @elseif ($rows->isEmpty())
                <x-card>
                    <x-empty-state icon="bx-calendar-check" title="Tidak ada yang jatuh tempo dalam {{ $days }} hari"
                        description="Layanan diambil dari menu Finance → Langganan. Tambahkan domain, hosting, SSL, atau maintenance klien di sana, atau mulai dari halaman Website klien." />
                </x-card>
            @else
                <x-card padding="p-0" class="overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-100 flex flex-wrap justify-between gap-2 text-sm">
                        <span class="font-semibold text-slate-800">{{ $rows->count() }} layanan dalam {{ $days }} hari</span>
                        <span class="text-slate-500">Total {{ $rupiah($rows->sum(fn ($r) => (float) $r['subscription']->amount)) }}</span>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            @php($s = $row['subscription'])
                            @php($caseStatus = $row['case']->status ?? 'perlu_dihubungi')
                            <li class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="shrink-0 w-20 text-center">
                                    <p class="text-sm font-bold text-slate-900">{{ \Carbon\Carbon::parse($row['date'])->locale('id')->translatedFormat('j M') }}</p>
                                    <x-badge :color="$dayTone($row['days'])">{{ $dayLabel($row['days']) }}</x-badge>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-slate-900">{{ $s->client?->company_name ?? '–' }}</p>
                                    <p class="text-sm text-slate-600">
                                        <span class="font-semibold">{{ $labels[$s->service_type] ?? $s->service_type }}</span> · {{ $s->name }}
                                        @if ($s->website) · {{ $s->website->domain }} @endif
                                        @if ($s->provider) · {{ $s->provider }} @endif
                                    </p>
                                </div>
                                <div class="sm:text-right shrink-0">
                                    <p class="text-sm font-semibold text-slate-900">{{ $rupiah($s->amount) }}</p>
                                    @if ($row['case'])
                                        <a href="{{ route('renewal.cases.show', $row['case']) }}"><x-badge :color="$statuses[$caseStatus]['color'] ?? 'slate'">{{ $statuses[$caseStatus]['label'] ?? $caseStatus }}</x-badge></a>
                                    @else
                                        <x-badge>{{ $statuses['perlu_dihubungi']['label'] }}</x-badge>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>

        <div class="space-y-4">
            <x-card padding="p-5">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Notifikasi terbaru</p>
                    @if ($unreadAlerts)
                        <form method="POST" action="{{ route('renewal.alerts.read') }}">@csrf
                            <button class="text-xs font-semibold text-brand-600">Tandai semua dibaca</button>
                        </form>
                    @endif
                </div>
                @forelse ($alerts as $alert)
                    <div class="mt-3 rounded-xl border-l-4 px-3 py-2 bg-slate-50 {{ ['red' => 'border-red-400', 'amber' => 'border-amber-400', 'blue' => 'border-blue-400'][$alert->levelColor()] }}">
                        <p class="text-sm font-semibold text-slate-800">
                            @if ($alert->url)<a href="{{ $alert->url }}" class="hover:underline">{{ $alert->title }}</a>@else{{ $alert->title }}@endif
                        </p>
                        @if ($alert->message)<p class="text-xs text-slate-600 mt-0.5">{{ $alert->message }}</p>@endif
                        <p class="text-[11px] text-slate-400 mt-1">{{ \App\Support\LocalTime::format($alert->created_at) }}</p>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Tidak ada notifikasi baru.</p>
                @endforelse
                <a href="{{ route('renewal.alerts') }}" class="mt-3 inline-block text-sm font-semibold text-brand-600">Semua notifikasi →</a>
            </x-card>

            <x-card padding="p-5" class="text-sm text-slate-600 space-y-2">
                <p class="font-semibold text-slate-900">Cara kerja</p>
                <p>Setiap pagi sistem mengecek jatuh tempo. Pada H-30, H-14, H-7, dan H-3 (domain, hosting, SSL) tim mendapat notifikasi internal.</p>
                <p>Invoice perpanjangan terbit otomatis, tapi <b>email ke klien baru terkirim setelah admin menyetujuinya</b> di menu Persetujuan email.</p>
                @if (config('renewal.notify_email'))
                    <p>Ringkasan notifikasi juga dikirim ke email tim setiap pagi.</p>
                @else
                    <p class="text-amber-700">Email tim belum diatur (RENEWAL_NOTIFY_EMAIL), jadi notifikasi hanya tampil di sini.</p>
                @endif
            </x-card>
        </div>
    </div>
@endsection
