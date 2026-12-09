@extends('layouts.app')
@section('title', 'Dashboard Utama')

@section('content')

    <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Ringkasan Operasional Agensi</h1>
            <p class="text-sm text-slate-500 mt-0.5">Pantau performa klien, progres proyek Web &amp; SEO, serta arus kas PT. Exito Bali Digital.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('pages.seo-analysis') }}"
            class="inline-flex items-center gap-2 min-h-10 px-3.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-purple-300 hover:bg-purple-50/50 transition whitespace-nowrap dark:bg-slate-900 dark:border-slate-800 dark:text-slate-100">
                <i class='bx bx-check-shield text-base text-purple-600' aria-hidden="true"></i> Audit SEO Klien
            </a>
            <a href="{{ route('pages.project-workspace') }}"
                class="inline-flex items-center gap-2 min-h-10 px-3.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:border-amber-300 hover:bg-amber-50/50 transition whitespace-nowrap dark:bg-slate-900 dark:border-slate-800 dark:text-slate-100">
                <i class='bx bx-target-lock text-base text-amber-600' aria-hidden="true"></i> Riset Kompetitor
            </a>
        </div>
    </div>

    @php
        // Urutan ditentukan dari apa yang jatuh tempo hari ini, bukan dari jenis data.
        // 'urgent' = kartu memaksa tindakan hari ini, dan hanya kartu begitu yang boleh
        // memakai bar kiri 3px (DESIGN bagian 6).
        // 'icon' dan 'tint' hanya untuk tampilan.
        $cards = [
            [
                'label' => 'Invoice Lewat Jatuh Tempo',
                'value' => $overdueInvoiceCount,
                'note' => 'Belum dibayar Rp ' . number_format((float) $overdueInvoiceAmount, 0, ',', '.'),
                'href' => route('pages.finance', ['tab' => 'invoices', 'status' => 'overdue']),
                'urgent' => $overdueInvoiceCount > 0,
                'icon' => 'bx-receipt',
                'tint' => 'bg-red-50 text-red-600',
                'noteColor' => $overdueInvoiceCount > 0 ? 'text-red-600 font-semibold' : 'text-slate-500',
            ],
            [
                'label' => 'Pengingat Gagal Terkirim',
                'value' => $failedReminderCount,
                'note' => 'Perlu dikirim ulang dari Finance',
                'href' => route('pages.finance', ['tab' => 'reminders', 'status' => 'failed']),
                'urgent' => $failedReminderCount > 0,
                'icon' => 'bx-bell-off',
                'tint' => 'bg-amber-50 text-amber-600',
                'noteColor' => $failedReminderCount > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500',
            ],
            [
                'label' => 'Request Menunggu',
                'value' => $requestProjectCount,
                'note' => 'Belum diubah menjadi project',
                'href' => route('pages.projects', ['status' => 'request']),
                'urgent' => $requestProjectCount > 0,
                'icon' => 'bx-list-plus',
                'tint' => 'bg-brand-50 text-brand-600',
                'noteColor' => 'text-slate-500',
            ],
            [
                'label' => 'Project Berjalan',
                'value' => $activeProjectCount,
                'note' => "Total {$totalProject} project di semua status",
                'href' => route('pages.projects', ['status' => 'in_progress']),
                'urgent' => false,
                'icon' => 'bx-briefcase',
                'tint' => 'bg-emerald-50 text-emerald-600',
                'noteColor' => 'text-slate-500',
            ],
        ];

        $pipeline = ['request' => 'Request', 'in_progress' => 'In Progress', 'completed' => 'Completed'];
        $pipelineColors = ['request' => 'bg-amber-500', 'in_progress' => 'bg-brand-600', 'completed' => 'bg-emerald-500'];
        $pipelineMax = max(1, (int) collect(array_keys($pipeline))->map(fn ($k) => (int) ($projectByStatus[$k] ?? 0))->max());

        // Label kartu aktivitas ditebak dari teks aksinya. Hanya tampilan, tidak menyimpan apa pun.
        $activityKinds = [
            ['keys' => ['kompetitor', 'competitor'], 'label' => 'Kompetitor', 'card' => 'bg-amber-50 border-amber-200', 'tag' => 'bg-amber-100 text-amber-700'],
            ['keys' => ['mockup'], 'label' => 'Mockup', 'card' => 'bg-purple-50 border-purple-200', 'tag' => 'bg-purple-100 text-purple-700'],
            ['keys' => ['proposal'], 'label' => 'Proposal', 'card' => 'bg-pink-50 border-pink-200', 'tag' => 'bg-pink-100 text-pink-700'],
            ['keys' => ['invoice', 'tagihan', 'bayar', 'lunas', 'payment'], 'label' => 'Finance', 'card' => 'bg-emerald-50 border-emerald-200', 'tag' => 'bg-emerald-100 text-emerald-700'],
            ['keys' => ['seo', 'cek ', 'analisis', 'analisa', 'pagespeed', 'crawler', 'schema', 'structured', 'aeo', 'geo', 'keyword', 'on-page', 'search console', 'ga4'], 'label' => 'SEO Klien', 'card' => 'bg-brand-50 border-purple-200', 'tag' => 'bg-brand-100 text-brand-700'],
            ['keys' => ['website', 'wordpress', 'build', 'tema', 'theme'], 'label' => 'Pembuatan Web', 'card' => 'bg-blue-50 border-blue-200', 'tag' => 'bg-blue-100 text-blue-700'],
        ];
        $activityKind = function ($action) use ($activityKinds) {
            $text = \Illuminate\Support\Str::lower((string) $action);
            foreach ($activityKinds as $kind) {
                if (\Illuminate\Support\Str::contains($text, $kind['keys'])) {
                    return $kind;
                }
            }
            return ['label' => 'Aktivitas', 'card' => 'bg-slate-50 border-slate-200', 'tag' => 'bg-slate-100 text-slate-600'];
        };
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-card class="p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm leading-snug min-w-0 flex-1 font-medium text-slate-500">Total Pemasukan Lunas</span>
                <span class="w-9 h-9 shrink-0 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class='bx bx-money text-lg' aria-hidden="true"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3">Rp {{ number_format((float) $paidRevenue, 0, ',', '.') }}</p>
            <div class="flex items-center gap-1.5 mt-2 text-xs">
                @if ($paidRevenueChange !== null)
                    <span class="font-semibold {{ $paidRevenueChange >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $paidRevenueChange > 0 ? '+' : '' }}{{ number_format($paidRevenueChange, 1, ',', '.') }}%</span>
                @else
                    <span class="font-semibold text-slate-400">—</span>
                @endif
                <span class="text-slate-400">dari bulan lalu</span>
            </div>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm leading-snug min-w-0 flex-1 font-medium text-slate-500">Total Klien Aktif</span>
                <span class="w-9 h-9 shrink-0 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><i class='bx bx-briefcase text-lg' aria-hidden="true"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3">{{ $activeClientCount }} Klien</p>
            <div class="flex items-center gap-2 mt-2 text-xs text-slate-500">
                <span class="px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 font-medium">{{ $activeSeoClientCount }} SEO</span>
                <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 font-medium">{{ $activeWebClientCount }} Web Dev</span>
            </div>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm leading-snug min-w-0 flex-1 font-medium text-slate-500">Rata-rata Skor SEO Klien</span>
                <span class="w-9 h-9 shrink-0 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center"><i class='bx bx-tachometer text-lg' aria-hidden="true"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3">{{ $averageSeoScore ?? '—' }} <span class="text-sm font-normal text-slate-400">/ 100</span></p>
            <p class="text-xs mt-2 text-slate-400">{{ $averageSeoScore !== null ? 'Berdasarkan hasil analisa tersimpan' : 'Belum ada data analisa tersimpan' }}</p>
        </x-card>

        <x-card class="p-5">
            <div class="flex items-center justify-between">
                <span class="text-sm leading-snug min-w-0 flex-1 font-medium text-slate-500">Tagihan Menunggu (DP/Unpaid)</span>
                <span class="w-9 h-9 shrink-0 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class='bx bx-time-five text-lg' aria-hidden="true"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3">Rp {{ number_format((float) $pendingInvoiceAmount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs"><span class="text-amber-600 font-semibold">{{ $pendingInvoiceCount }} Invoice</span> <span class="text-slate-400">menunggu pelunasan</span></p>
        </x-card>
    </div>

    @php
        $chartMax = max(1, (float) $revenueChart->flatMap(fn ($month) => [$month['web'], $month['seo']])->max());
        $chartAxisLabels = [1, 0.75, 0.5, 0.25, 0];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6 items-stretch">
        <x-card class="lg:col-span-2 p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Pemasukan Jasa Web vs Jasa SEO</h2>
                    <p class="text-xs text-slate-500 mt-1">Perbandingan pendapatan bulanan berdasarkan kategori layanan (dalam Juta Rupiah)</p>
                </div>
                <span class="text-xs font-medium px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 whitespace-nowrap">6 Bulan Terakhir</span>
            </div>
            <div class="flex gap-3" style="display: {{ ($revenueChart->sum('web') + $revenueChart->sum('seo')) > 0 ? 'flex' : 'none' }}">
                <div class="h-52 shrink-0 flex flex-col justify-between pb-1 text-[10px] text-slate-400 text-right">
                    @foreach ($chartAxisLabels as $axisRatio)
                        <span>Rp {{ number_format($chartMax * $axisRatio, 1, ',', '.') }}jt</span>
                    @endforeach
                </div>
                <div class="min-w-0 flex-1">
                    <div class="relative h-52 border-b border-slate-200">
                        <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                            @foreach ($chartAxisLabels as $axisRatio)
                                <div class="border-t border-slate-100"></div>
                            @endforeach
                        </div>
                        <div class="relative z-10 h-full flex items-end justify-around gap-1 sm:gap-3 px-1">
                            @foreach ($revenueChart as $month)
                                <div class="h-full flex-1 flex items-end justify-center gap-1 sm:gap-2">
                                    <div class="w-4 sm:w-7 rounded-t-md bg-brand-600 hover:bg-brand-700 transition-colors" title="Web: Rp {{ number_format($month['web'], 1, ',', '.') }}jt" style="height: {{ $month['web'] > 0 ? max(2, round($month['web'] / $chartMax * 100)) : 0 }}%"></div>
                                    <div class="w-4 sm:w-7 rounded-t-md bg-purple-500 hover:bg-purple-600 transition-colors" title="SEO: Rp {{ number_format($month['seo'], 1, ',', '.') }}jt" style="height: {{ $month['seo'] > 0 ? max(2, round($month['seo'] / $chartMax * 100)) : 0 }}%"></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-around gap-1 pt-2 text-[11px] text-slate-500">
                        @foreach ($revenueChart as $month)
                            <span class="flex-1 text-center">{{ $month['label'] }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="flex items-center justify-center gap-5 mt-4 text-xs text-slate-600" style="display: {{ ($revenueChart->sum('web') + $revenueChart->sum('seo')) > 0 ? 'flex' : 'none' }}">
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-sm bg-brand-600"></span>Jasa Web</span>
                <span class="inline-flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-sm bg-purple-500"></span>Jasa SEO</span>
            </div>
            <div class="py-5 text-center" style="display: {{ ($revenueChart->sum('web') + $revenueChart->sum('seo')) > 0 ? 'none' : 'block' }}">
                <p class="text-sm text-slate-500">Belum ada pemasukan lunas dalam 6 bulan terakhir</p>
            </div>
        </x-card>

        <x-card class="p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-slate-900">Aktivitas Analisa Terbaru</h2>
                    <span class="text-xs text-brand-600 font-semibold">Live</span>
                </div>
                <div class="space-y-3">
                    @forelse ($recentActivities as $activity)
                        @php
                            $kind = $activityKind($activity->action);
                        @endphp
                        @if ($activity->project_id)
                            <a href="{{ route('pages.projects.show', $activity->project_id) }}"
                                class="block rounded-xl border p-3 hover:shadow-md hover:-translate-y-0.5 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500 {{ $kind['card'] }}">
                        @else
                            <div class="rounded-xl border p-3 {{ $kind['card'] }}">
                        @endif
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-md {{ $kind['tag'] }}">{{ $kind['label'] }}</span>
                                <span class="text-[11px] text-slate-400 whitespace-nowrap">{{ $activity->created_at->locale('id')->diffForHumans() }}</span>
                            </div>
                            <p class="text-sm font-bold text-slate-900 truncate mt-1.5">{{ $activity->client_name }}</p>
                            <p class="text-xs text-slate-600 truncate mt-0.5">{{ $activity->action }}</p>
                        @if ($activity->project_id)
                            </a>
                        @else
                            </div>
                        @endif
                    @empty
                        <div class="py-6 text-center">
                            <p class="text-sm text-slate-700">Belum ada aktivitas tercatat.</p>
                            <a href="{{ route('pages.request') }}" class="inline-flex items-center px-1 mt-2 min-h-11 text-sm text-brand-600 hover:underline">Buat request pertama</a>
                        </div>
                    @endforelse
                </div>
            </div>
            <a href="{{ route('pages.projects') }}" class="mt-4 w-full inline-flex items-center justify-center min-h-10 text-xs font-semibold text-slate-600 hover:text-brand-600 bg-slate-50 hover:bg-brand-50/60 rounded-xl transition-colors">Lihat Semua Progres Proyek &rarr;</a>
        </x-card>
    </div>

    <section class="mb-6" aria-labelledby="today-actions-heading">
        <div class="flex items-center justify-between mb-3">
            <h2 id="today-actions-heading" class="text-sm font-bold text-slate-900">Perlu Tindakan Hari Ini</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            @foreach ($cards as $card)
                <a href="{{ $card['href'] }}"
                    @class([
                        'flex items-center justify-between gap-3 bg-white rounded-xl p-4 hover:shadow-md transition',
                        'border border-slate-200' => !$card['urgent'],
                        'border border-slate-200 border-l-[3px] border-l-brand-600' => $card['urgent'],
                    ])>
                    <div class="min-w-0">
                        <p class="text-xs text-slate-600">{{ $card['label'] }}</p>
                        <p class="text-xl font-bold text-slate-900 tabular-nums mt-1">{{ $card['value'] }}</p>
                        <p class="text-[11px] mt-1 {{ $card['noteColor'] }}">{{ $card['note'] }}</p>
                    </div>
                    <span class="w-9 h-9 rounded-lg flex items-center justify-center flex-shrink-0 {{ $card['tint'] }}"><i class='bx {{ $card['icon'] }} text-lg' aria-hidden="true"></i></span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6 items-start">
        <div class="space-y-5">
        <x-card>
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-semibold text-slate-900">Pipeline Project</h2>
                    <p class="text-xs text-slate-500 mt-1">Sebaran status project saat ini</p>
                </div>
                <a href="{{ route('pages.projects') }}"
                    class="inline-flex items-center px-3 min-h-9 rounded-lg bg-slate-50 text-xs font-semibold text-slate-600 hover:text-brand-700 transition">Lihat semua</a>
            </div>

            <div class="space-y-4">
                @foreach ($pipeline as $key => $label)
                    @php
                        $count = (int) ($projectByStatus[$key] ?? 0);
                    @endphp
                    <a href="{{ route('pages.projects', ['status' => $key]) }}" class="block group">
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <span class="text-slate-700 group-hover:text-brand-700">{{ $label }}</span>
                            <span class="font-bold tabular-nums text-slate-900">{{ $count }}</span>
                        </div>
                        <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $pipelineColors[$key] }}" style="width: {{ round($count / $pipelineMax * 100) }}%"></div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="border-t border-slate-200 mt-6 pt-4 flex items-center justify-between gap-3">
                <p class="text-sm text-slate-600">Omzet {{ \App\Support\Period::isCurrentMonth() ? 'bulan ini' : \App\Support\Period::label() }}</p>
                <a href="{{ route('pages.reports') }}"
                    class="inline-flex items-center px-1 min-h-11 gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 hover:underline">
                    <span class="tabular-nums">Rp {{ number_format((float) $monthlyRevenue, 0, ',', '.') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </x-card>

        </div>

        <div>
        <x-card>
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-slate-900">Project Perlu Perhatian</h2>
                <a href="{{ route('pages.projects') }}" class="inline-flex items-center px-3 min-h-9 rounded-lg bg-slate-50 text-xs font-semibold text-slate-600 hover:text-brand-700 transition">Lihat semua</a>
            </div>
            @if (count($attentionProjects) === 0)
                <x-empty-state icon="bx-check-circle" title="Tidak ada yang menunggu hari ini"
                    description="Semua request sudah diproses dan tidak ada project yang sedang berjalan.">
                    <a href="{{ route('pages.request') }}" class="inline-flex items-center px-1 min-h-11 text-sm text-brand-600 hover:underline">Buat request baru</a>
                </x-empty-state>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($attentionProjects as $project)
                        <a href="{{ route('pages.projects.show', $project) }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 p-4 hover:shadow-md hover:border-brand-500 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-full bg-brand-50 text-brand-700 text-xs font-bold flex items-center justify-center flex-shrink-0">
                                    {{ strtoupper(substr($project->client_name ?? $project->name, 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 truncate">{{ $project->name }}</p>
                                    <p class="text-xs text-slate-600 mt-0.5 truncate">{{ $project->client_name }} &middot; {{ $project->serviceTypeLabel() }}</p>
                                </div>
                            </div>
                            @php $projectStatusColor = ['request' => 'amber', 'in_progress' => 'blue', 'completed' => 'emerald'][$project->status] ?? 'slate'; @endphp
                            <x-badge :color="$projectStatusColor">{{ $project->statusLabel() }}</x-badge>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
        </div>
    </div>

@endsection
