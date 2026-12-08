@extends('layouts.app')

@section('title', 'Workspace')

@section('content')

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Workspace Proyek</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola mockup, SEO, dan hasil analisis proyek klien.</p>
        </div>
    </div>

    @if (session('success'))

        <div class="mb-6 px-4 py-3 rounded-md bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>

    @endif

    @if (session('error'))

        <div class="mb-6 px-4 py-3 rounded-md bg-red-50 text-red-700 text-sm">{{ session('error') }}</div>

    @endif

    @if ($errors->any())

        <div class="mb-6 px-4 py-3 rounded-md bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>

    @endif

    @if ($project && $project->isCompetitorResearch())
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <p class="flex items-start gap-2">
                <i class='bx bx-target-lock text-lg shrink-0' aria-hidden="true"></i>
                <span><strong>Riset Kompetitor</strong>@if ($project->competitorForClient) untuk klien <strong>{{ $project->competitorForClient->company_name }}</strong>@endif.
                    Hasil ini terpisah dan tidak masuk ke Clients &amp; CRM, daftar proyek, dashboard, maupun laporan klien.</span>
            </p>
            <a href="{{ route('pages.projects', array_filter(['view' => 'kompetitor', 'client' => $project->competitor_for_client_id])) }}"
                class="shrink-0 inline-flex items-center min-h-9 px-3 rounded-lg bg-white border border-amber-200 text-xs font-semibold hover:bg-amber-100 transition">Semua riset kompetitor</a>
        </div>
    @endif

    @if ($project && ($moveTargets ?? collect())->isNotEmpty() && !($viewingRun ?? null))
        <details class="mb-4 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            <summary class="cursor-pointer font-semibold text-slate-700">Ini sebenarnya website kompetitor? Pindahkan ke Riset Kompetitor</summary>
            <form method="POST" action="{{ route('pages.projects.move-to-competitor', $project) }}" class="mt-3 flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <label class="flex-1 min-w-0">
                    <span class="block text-xs font-semibold text-slate-600 mb-1">Kompetitor dari klien</span>
                    <select name="competitor_for_client_id" required class="w-full min-h-11 rounded-md border border-slate-300 bg-white px-3 text-sm">
                        <option value="">-- Pilih klien Exito --</option>
                        @foreach ($moveTargets as $target)
                            <option value="{{ $target->id }}">{{ $target->company_name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="shrink-0 inline-flex items-center justify-center min-h-11 px-4 rounded-lg bg-amber-500 text-white text-sm font-semibold hover:bg-amber-600 transition">
                    <i class='bx bx-transfer-alt mr-1.5' aria-hidden="true"></i> Pindahkan
                </button>
            </form>
            <p class="mt-2 text-xs text-slate-500">Hasil analisa dan riwayatnya ikut pindah. Data klien yang otomatis terbentuk dari URL ini dihapus dari Clients &amp; CRM bila tidak dipakai di proyek, langganan, atau invoice lain.</p>
        </details>
    @endif

    @if ($project && ($viewingRun ?? null))
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
            <p class="flex items-start gap-2">
                <i class='bx bx-history text-lg shrink-0' aria-hidden="true"></i>
                <span>Anda melihat <strong>riwayat analisa {{ $viewingRun->label() }}</strong>. Tombol pemeriksaan di halaman ini tetap menjalankan analisa pada data terbaru.</span>
            </p>
            <a href="{{ route('pages.project-workspace', ['project' => $project->id]) }}"
                class="shrink-0 inline-flex items-center min-h-9 px-3 rounded-lg bg-white border border-blue-200 text-xs font-semibold hover:bg-blue-100 transition">Kembali ke hasil terbaru</a>
        </div>
    @elseif ($project && ($seoProgress['running'] ?? false))
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-800">
            <p class="flex items-start gap-2">
                <i class='bx bx-loader-alt bx-spin text-lg shrink-0' aria-hidden="true"></i>
                <span><strong>Analisa baru sedang berjalan</strong>: {{ $seoProgress['done'] }} dari {{ $seoProgress['total'] }} pemeriksaan selesai{{ $seoProgress['failed'] ? ', ' . $seoProgress['failed'] . ' gagal' : '' }}.
                    @if (($seoRuns ?? collect())->isNotEmpty()) Hasil sebelumnya sudah disimpan di Riwayat Analisa, jadi angka yang tampil di bawah hanya hasil baru. @endif Halaman ini memperbarui sendiri setiap 20 detik sampai semua pemeriksaan selesai.</span>
            </p>
            <a href="{{ route('pages.project-workspace', ['project' => $project->id]) }}"
                class="shrink-0 inline-flex items-center min-h-9 px-3 rounded-lg bg-white border border-brand-100 text-xs font-semibold hover:bg-brand-100 transition">Muat ulang</a>
        </div>
        <script>
            // Muat ulang otomatis selama analisa berjalan, kecuali saat pengguna sedang mengisi form.
            (function () {
                function refresh() {
                    var el = document.activeElement;
                    if (el && /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName)) {
                        return setTimeout(refresh, 20000);
                    }
                    window.location.reload();
                }
                setTimeout(refresh, 20000);
            })();
        </script>
    @endif

   
    @if (!$project)

        <a href="{{ route('pages.projects') }}"

            class="group block bg-white border-2 border-dashed border-slate-200 rounded-2xl px-6 py-12 sm:py-16 text-center hover:border-brand-300 hover:bg-brand-50/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 transition">

            <div

                class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/60 group-hover:bg-brand-100 group-hover:ring-brand-100/60 transition">

                <i class='bx bx-folder-open text-3xl' aria-hidden="true"></i>

            </div>

            <h3 class="text-base font-semibold text-slate-800">

                Project tidak tersedia.

            </h3>

            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                Pilih project di atas terlebih dahulu untuk melihat dan mengelola hasil analisis di sini.
            </p>

            <span

                class="mt-6 inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white group-hover:bg-brand-700 transition">

                Buka menu Project

                <i class='bx bx-right-arrow-alt text-lg transition-transform group-hover:translate-x-1'

                    aria-hidden="true"></i>

            </span>

        </a>

    @else

        {{-- Satu layar, satu jalur kerja. Kolom kiri: identitas project lalu daftar

        tahap yang bisa ditekan; kolom kanan: isi tahap yang dipilih. Jalur Mockup

        memimpin untuk project website (produk utama); jalur Backlink belum dibuat

        sebagai jalur sendiri karena publishing-nya belum ada, jadi hanya kebutuhan

        backlink yang ikut muncul di kartu Kebutuhan jalur SEO. --}}

        @php

            $seo = $project->seo_requirements ?? [];

            $backlink = $project->backlink_requirements ?? [];

            $cmsPlatform = $seo['cms_platform'] ?? null;

            $keywordList = collect(explode(',', $seo['keywords'] ?? ''))

                ->map(fn($k) => trim($k))

                ->filter()

                ->values();

            // URL kebutuhan hanya dari layanan yang masih dicentang: form edit

            // tidak menghapus blob lama, jadi data basi tidak boleh membuat

            // langkah "Kebutuhan" terlihat selesai.

            $seoUrl = $project->wants_seo ? ($seo['target_url'] ?? null) : null;

            $backlinkUrl = $project->wants_backlink ? ($backlink['target_url'] ?? null) : null;

            $resolvedUrl = $seoUrl ?: $backlinkUrl;

            $aiRecommendations = $seo['ai_recommendations'] ?? null;

            $aiTopics = $seo['ai_identified_topics'] ?? null;

            $discoveredCompetitors = collect(explode("\n", $seo['competitors'] ?? ''))

                ->map(fn($u) => trim($u))

                ->filter()

                ->values();

            $pagespeed = $seo['pagespeed'] ?? null;

            $competitorPagespeed = $seo['competitor_pagespeed'] ?? null;

            $searchConsole = $seo['search_console'] ?? null;

            $ga4 = $seo['google_analytics'] ?? null;

            $tracks = [];

            if (in_array('website', $project->serviceTypes())) {

                $tracks['mockup'] = [

                    'label' => 'Mockup Website',

                    'icon' => 'bx-palette',

                    'steps' => [

                        [

                            'key' => 'tinjau',

                            'label' => 'Mockup Website',

                            'done' => $mockupSet->count() === 3 && $mockupSet->every(

                                fn ($candidate) => in_array($candidate->status, [

                                    \App\Models\MockupCandidate::STATUS_AWAITING_REVIEW,

                                    \App\Models\MockupCandidate::STATUS_TEAM_APPROVED,

                                    \App\Models\MockupCandidate::STATUS_SENT,

                                    \App\Models\MockupCandidate::STATUS_CHOSEN,

                                    \App\Models\MockupCandidate::STATUS_REJECTED,

                                ], true) && ! $candidate->hasFailed() && ! $candidate->isRunning()

                            ),

                            'views' => ['workspace.mockup-gate'],

                        ],

                    ],

                ];

            }

            if ($project->wants_seo || $project->wants_backlink) {

                $seoTrackLabel = match (true) {

                    $project->wants_seo && $project->wants_backlink => 'SEO & Backlink',

                    $project->wants_seo => 'SEO',

                    default => 'Backlink',

                };

                $tracks['seo'] = [

                    'label' => $seoTrackLabel,

                    'steps' => [

                        [
                            'key' => 'teknis',
                            'label' => 'Technical & On-Page Checklist',
                            'done' => false,
                            'views' => ['workspace.seo-geo'],
                        ],
                        [
                            'key' => 'analisis',
                            'label' => 'Peringkat Kata Kunci',
                            'done' => (bool) $aiRecommendations,
                            'views' => ['workspace.seo-analysis'],
                        ],
                        [
                            'key' => 'performa',
                            'label' => 'Performa (PageSpeed)',
                            'done' => (bool) $pagespeed,
                            'views' => ['workspace.seo-pagespeed', 'workspace.seo-competitor-pagespeed'],
                        ],
                        [
                            'key' => 'traffic',
                            'label' => 'Laporan Traffic',
                            'done' => (bool) ($searchConsole ?: $ga4 ?: ($seo['semrush_report'] ?? null)),
                            'views' => ['workspace.seo-search-console', 'workspace.seo-ga4', 'workspace.seo-analysis-report'],
                        ],
                        [
                            'key' => 'kebutuhan',
                            'label' => 'Kebutuhan SEO',
                            'done' => (bool) $resolvedUrl,
                            'views' => ['workspace.seo-requirements'],
                        ],

                    ],

                ];

            }

            // Tahap yang dibuka lebih dulu: tahap nyata pertama yang belum selesai.

            $initialStep = [];

            foreach ($tracks as $trackKey => $track) {

                $open = $track['steps'][0]['key'];

                foreach ($track['steps'] as $stage) {

                    if (!$stage['done']) {

                        $open = $stage['key'];

                        break;

                    }

                }

                $initialStep[$trackKey] = $open;

            }

            $initialTrack = array_key_first($tracks);

            $stageKeys = collect($tracks)

                ->map(fn($track) => collect($track['steps'])->pluck('key')->all())

                ->all();

        @endphp

        @if (empty($tracks))

            {{-- Project murni SEO/Backlink tanpa jalur yang cocok, atau data yang

            belum lengkap: jangan tinggalkan rel dan panel kosong. --}}

            <x-card>

                <x-empty-state icon="bx-inbox" title="Belum ada jalur kerja untuk project ini"

                    description="Jalur kerja muncul otomatis mengikuti layanan yang dicentang pada project." />

            </x-card>
        @else

        <script>
            function workspaceRail(stageKeys, initial) {
                return {
                    stageKeys: stageKeys,
                    track: initial.track,
                    step: initial.step,
                    railOpen: (function() {
                        const saved = localStorage.getItem('siteflow_workspace_rail_open');
                        return saved !== null ? saved === 'true' : window.matchMedia('(min-width: 1536px)').matches;
                    })(),
                    toggleRail() {
                        this.railOpen = !this.railOpen;
                        localStorage.setItem('siteflow_workspace_rail_open', this.railOpen);
                    },
                    showTrack(key) {
                        this.track = key;
                        history.replaceState(null, '', '#' + this.step[key]);
                    },
                    show(track, key) {
                        this.track = track;
                        this.step[track] = key;
                        history.replaceState(null, '', '#' + key);
                    },
                    init() {
                        const hash = location.hash.slice(1);
                        if (!hash) {
                            return;
                        }
                        for (const track of Object.keys(this.stageKeys)) {
                            if (this.stageKeys[track].includes(hash)) {
                                this.track = track;
                                this.step[track] = hash;
                            }
                        }
                    },
                };
            }
        </script>

        <div x-data="workspaceRail(@js($stageKeys), @js(['track' => $initialTrack, 'step' => $initialStep]))"

            class="flex flex-col lg:flex-row gap-6 items-start">

            {{-- Info klien tetap di sisi kiri; tab utama tersedia di atas panel kerja. --}}

            <aside class="w-full lg:w-64 flex-shrink-0 transition-all duration-200"

                x-show="railOpen"

                x-transition:enter="transition ease-out duration-150"

                x-transition:enter-start="opacity-0 -translate-x-2"

                x-transition:enter-end="opacity-100 translate-x-0"

                x-transition:leave="transition ease-in duration-100"

                x-transition:leave-start="opacity-100 translate-x-0"

                x-transition:leave-end="opacity-0 -translate-x-2">

                {{-- Bar kontrol rel: tombol ciutkan / sembunyikan --}}

                <div class="mb-3 flex items-center justify-between gap-2">

                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Info Klien</span>

                    <button type="button"

                        @click="toggleRail()"

                        class="min-h-11 inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:text-slate-800 hover:bg-slate-100 rounded-md transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"

                        title="Sembunyikan sidebar info untuk memperluas workspace"

                        aria-label="Sembunyikan sidebar info">

                        <i class='bx bx-chevron-left text-base' aria-hidden="true"></i>

                        <span>Sembunyikan</span>

                    </button>

                </div>

                <div class="space-y-4">

                    @include('workspace.info')

                </div>

            </aside>

            {{-- PANEL: kartu milik tahap yang dipilih (fleksibel mengambil sisa lebar ruang) --}}

            <div class="flex-1 min-w-0 w-full">
                <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Navigasi Workspace">
                    @foreach ($tracks as $trackKey => $track)
                        @foreach ($track['steps'] as $stage)
                            <button type="button"
                                @click="show('{{ $trackKey }}', '{{ $stage['key'] }}')"
                                :class="track === '{{ $trackKey }}' && step['{{ $trackKey }}'] === '{{ $stage['key'] }}' ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                                :aria-current="track === '{{ $trackKey }}' && step['{{ $trackKey }}'] === '{{ $stage['key'] }}' ? 'page' : null"
                                class="min-h-10 rounded-full px-4 py-2 text-xs font-semibold transition">
                                @if ($stage['done'])
                                    <i class='bx bx-check-circle mr-1' aria-hidden="true"></i>
                                @endif
                                {{ $stage['label'] }}
                            </button>
                        @endforeach
                    @endforeach
                </div>
                {{-- Tombol Download Report (PDF) hanya untuk jalur SEO --}}
                @if ($project && ($project->wants_seo || $project->wants_backlink))
                    <div x-show="track === 'seo'" x-cloak class="grid grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
                        @php
                            $seoScore = $seoReport['scores']['seo']['value'] ?? null;
                            $geoScore = $seoReport['scores']['geo']['value'] ?? null;
                            $speedScore = $seoReport['pagespeed']['scores']['performance'] ?? null;
                            $organicTraffic = data_get($project->seo_requirements, 'semrush_report.metrics.organic_traffic');
                            $workspaceScoreCards = [
                                ['Skor SEO Keseluruhan', $seoScore, 'text-emerald-600', '/ 100'],
                                ['GEO / AEO Readiness', $geoScore, 'text-purple-600', '/ 100'],
                                ['Core Web Vitals (Speed)', $speedScore, 'text-sky-600', '/ 100'],
                                ['Estimasi Trafik Organik', is_numeric($organicTraffic) ? number_format((int) $organicTraffic, 0, ',', '.') : null, 'text-slate-900', 'kunjungan/bulan'],
                            ];
                        @endphp
                        @foreach ($workspaceScoreCards as [$scoreLabel, $scoreValue, $scoreColor, $scoreSuffix])
                            <x-card padding="p-4">
                                <p class="text-xs text-slate-500">{{ $scoreLabel }}</p>
                                <p class="mt-2 text-2xl font-bold {{ $scoreColor }}">{{ $scoreValue ?? '—' }} <span class="text-xs font-normal text-slate-400">{{ $scoreSuffix }}</span></p>
                            </x-card>
                        @endforeach
                    </div>
                    <div x-show="track === 'seo'" x-cloak class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="seo-history" class="text-xs font-semibold text-slate-600 inline-flex items-center gap-1">
                                <i class='bx bx-history text-sm' aria-hidden="true"></i> Riwayat Analisa
                            </label>
                            <select id="seo-history" onchange="window.location.href = this.value"
                                class="min-h-11 min-w-0 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700">
                                <option value="{{ route('pages.project-workspace', ['project' => $project->id]) }}" @selected(! ($viewingRun ?? null))>Terbaru</option>
                                @foreach ($seoRuns ?? [] as $seoRun)
                                    <option value="{{ route('pages.project-workspace', ['project' => $project->id, 'run' => $seoRun->id]) }}" @selected(($viewingRun->id ?? null) === $seoRun->id)>{{ $seoRun->label() }}</option>
                                @endforeach
                            </select>
                            @if (($seoRuns ?? collect())->isEmpty())
                                <span class="text-xs text-slate-500">Belum ada riwayat. Riwayat tersimpan otomatis setiap kali analisa diulang.</span>
                            @endif
                        </div>
                        <a href="{{ route('pages.projects.seo-backlink.report.download', array_filter(['project' => $project->id, 'run' => $viewingRun->id ?? null])) }}"
                            class="min-h-11 inline-flex items-center gap-2 text-xs font-semibold text-brand-600 hover:text-brand-700 border border-slate-300 hover:bg-brand-50 px-3 py-2 rounded-md transition shadow-xs">
                            <i class='bx bx-download text-sm' aria-hidden="true"></i> Download Report (PDF)
                        </a>
                    </div>
                @endif

                {{-- Tombol untuk menampilkan kembali sidebar jika sedang disembunyikan --}}

                <div x-show="!railOpen" x-cloak class="mb-4">

                    <button type="button"

                        @click="toggleRail()"

                        class="min-h-11 inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 rounded-md shadow-xs transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">

                        <i class='bx bx-sidebar text-base text-brand-600' aria-hidden="true"></i>

                        <span>Tampilkan Info Klien</span>

                        <span class="text-slate-600 font-normal">({{ $project->name }})</span>

                    </button>

                </div>

                @foreach ($tracks as $trackKey => $track)

                    @foreach ($track['steps'] as $stage)

                        <div

                            x-show="track === '{{ $trackKey }}' && step['{{ $trackKey }}'] === '{{ $stage['key'] }}'">

                            @foreach ($stage['views'] as $partial)

                                @include($partial)

                            @endforeach

                        </div>

                    @endforeach

                @endforeach

            </div>

        </div>

        @endif

    @endif

@endsection

