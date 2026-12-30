@extends('layouts.app')
@section('title', $article->title)

@php
    $summary = $report['summary'];
    $stats = $report['stats'];
    $sim = $article->similarity_result ?? [];
    $statusIcon = [
        'pass' => ['bx-check-circle', 'text-emerald-600'],
        'review' => ['bx-error-circle', 'text-amber-600'],
        'info' => ['bx-info-circle', 'text-slate-400'],
    ];
    $stateLabel = ['exact' => ['Ada', 'emerald'], 'variant' => ['Variasi', 'blue'], 'missing' => ['Belum ada', 'amber'], 'empty' => ['Kosong', 'slate']];
    $linkTone = ['ok' => 'emerald', 'redirect' => 'blue', 'broken' => 'red', 'error' => 'red', 'blocked' => 'slate', 'failed' => 'amber'];
    $scoreRing = ['emerald' => 'text-emerald-600', 'amber' => 'text-amber-500', 'red' => 'text-red-500', 'slate' => 'text-slate-400'][$article->scoreColor()];
    $groups = collect($report['checks'])->groupBy('group');
    $btn = 'inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition';
@endphp

@section('content')
    <x-page-header :title="$article->title">
        <x-slot:subtitle>
            {{ $article->website ?: 'Website belum diisi' }} &middot; {{ $report['profile_label'] }}
            @if ($article->last_checked_at) &middot; diperiksa {{ \App\Support\LocalTime::format($article->last_checked_at) }} @endif
        </x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.index') }}" class="{{ $btn }}">Semua artikel</a>
            <a href="{{ route('articles.versions', $article) }}" class="{{ $btn }}"><i class='bx bx-history'></i> Riwayat versi</a>
            <a href="{{ route('articles.export', $article) }}" class="{{ $btn }}"><i class='bx bx-download'></i> Ekspor CSV</a>
            <a href="{{ route('articles.edit', $article) }}" class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-edit-alt'></i> Edit artikel
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($article->isCheckingSimilarity())
        <script>setTimeout(() => window.location.reload(), 15000);</script>
    @endif

    {{-- Ringkasan --}}
    <x-card padding="p-6" class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center gap-6">
            <div class="flex items-center gap-5">
                <div class="relative w-24 h-24 shrink-0">
                    <svg viewBox="0 0 36 36" class="w-24 h-24 -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#e2e8f0" stroke-width="3"></circle>
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                            class="{{ $scoreRing }}" stroke-dasharray="{{ $report['score'] }}, 100"></circle>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-bold text-slate-900">{{ $report['score'] }}</span>
                        <span class="text-[10px] uppercase tracking-wide text-slate-500 font-semibold">dari 100</span>
                    </div>
                </div>
                <div>
                    <p class="text-lg font-bold text-slate-900">{{ $summary['ready'] ? 'Siap publish setelah dibaca editor' : 'Perlu review sebelum publish' }}</p>
                    <p class="text-sm text-slate-600 mt-0.5">{{ $summary['verdict'] }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-badge color="emerald">{{ $summary['pass'] }} lolos</x-badge>
                        <x-badge color="amber">{{ $summary['review'] }} perlu review</x-badge>
                        <x-badge>{{ $summary['info'] }} info</x-badge>
                    </div>
                </div>
            </div>
            <div class="md:ml-auto grid grid-cols-3 sm:grid-cols-6 gap-3 text-center">
                @foreach ([['Kata', $stats['words']], ['Menit baca', $stats['reading_minutes']], ['H2', $stats['h2']], ['H3', $stats['h3']], ['Link internal', $stats['internal_links']], ['Link eksternal', $stats['external_links']]] as [$name, $value])
                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                        <p class="text-lg font-bold text-slate-900">{{ $value }}</p>
                        <p class="text-xs text-slate-500">{{ $name }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <p class="mt-4 text-xs text-slate-500">Skor = persentase poin checklist yang lolos. Skor tinggi tidak menjamin artikel ranking; isi, keahlian, dan kebutuhan pembaca tetap yang utama.</p>
    </x-card>

    {{-- Aksi pemeriksaan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 items-start">
            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Cek kemiripan konten</p>
                <p class="text-sm text-slate-500 mt-0.5">Mencari kalimat artikel di Google lalu menghitung bagian yang sama. Hasilnya indikasi untuk ditinjau, bukan bukti plagiarisme.</p>

                @if ($article->isCheckingSimilarity())
                    <div class="mt-4 rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-800 flex items-center gap-2">
                        <i class='bx bx-loader-alt bx-spin'></i> Sedang diperiksa… halaman memuat ulang sendiri.
                    </div>
                @elseif ($article->similarity_status === 'failed')
                    <div class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $sim['error'] ?? 'Pemeriksaan gagal.' }}</div>
                @elseif ($article->similarity_status === 'done')
                    @php($pct = (float) ($sim['overall_percent'] ?? 0))
                    @php($high = $pct >= (int) config('article_seo.similarity.review_above', 15))
                    <div class="mt-4 rounded-xl px-4 py-3 {{ $high ? 'bg-amber-50' : 'bg-emerald-50' }}">
                        <p class="text-2xl font-bold {{ $high ? 'text-amber-700' : 'text-emerald-700' }}">{{ $pct }}%</p>
                        <p class="text-sm {{ $high ? 'text-amber-800' : 'text-emerald-800' }}">kemiripan dengan {{ count($sim['sources'] ?? []) }} sumber</p>
                        <p class="text-xs text-slate-500 mt-1">Dicek {{ \App\Support\LocalTime::format($article->similarity_checked_at) }}</p>
                    </div>
                    @if (($report['similarity']['state'] ?? '') === 'stale')
                        <p class="mt-2 text-xs text-amber-700">Konten sudah berubah sejak dicek. Cek ulang.</p>
                    @endif
                @endif

                <form method="POST" action="{{ route('articles.check-similarity', $article) }}" class="mt-4">
                    @csrf
                    <button class="w-full min-h-11 rounded-xl bg-slate-800 px-4 text-sm font-semibold text-white hover:bg-slate-900 disabled:opacity-50" @disabled($article->isCheckingSimilarity())>
                        {{ $article->similarity_status === 'done' || $article->similarity_status === 'failed' ? 'Cek ulang kemiripan' : 'Cek kemiripan' }}
                    </button>
                </form>
            </x-card>

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Cek status link</p>
                <p class="text-sm text-slate-500 mt-0.5">Membuka setiap link di artikel dan menandai yang rusak (maks. {{ config('article_seo.link_check.max_links') }} link).</p>
                @if ($article->link_checked_at)
                    <p class="mt-3 text-xs text-slate-500">Terakhir dicek {{ \App\Support\LocalTime::format($article->link_checked_at) }}</p>
                @endif
                <form method="POST" action="{{ route('articles.check-links', $article) }}" class="mt-4" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button class="w-full min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60" :disabled="busy">
                        <span x-show="!busy">Cek status link</span><span x-show="busy" x-cloak>Mengecek link…</span>
                    </button>
                </form>
            </x-card>

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Lainnya</p>
                <form method="POST" action="{{ route('articles.recheck', $article) }}" class="mt-3">
                    @csrf
                    <button class="w-full min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Periksa ulang</button>
                </form>
                <form method="POST" action="{{ route('articles.destroy', $article) }}" class="mt-2"
                    onsubmit="return confirm('Hapus artikel ini beserta seluruh riwayat versinya?')">
                    @csrf @method('DELETE')
                    <button class="w-full min-h-11 rounded-xl px-4 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus artikel</button>
                </form>
            </x-card>
    </div>

    {{-- Checklist: dua kolom seimbang --}}
    @php($groupList = collect($groups)->map(fn ($checks, $group) => compact('group', 'checks'))->values())
    @php($columns = [[], []])
    @php($weight = [0, 0])
    @foreach ($groupList as $item)
        @php($target = $weight[0] <= $weight[1] ? 0 : 1)
        @php($columns[$target][] = $item)
        @php($weight[$target] += count($item['checks']) + 2)
    @endforeach
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
        @foreach ($columns as $column)
            <div class="space-y-4">
                @foreach ($column as $item)
                    @php($group = $item['group'])
                    @php($checks = $item['checks'])
                    <x-card padding="p-4">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-slate-900">{{ $group }}</p>
                            @php($open = $checks->where('status', 'review')->count())
                            @if ($open)
                                <x-badge color="amber">{{ $open }} perlu review</x-badge>
                            @else
                                <x-badge color="emerald">Beres</x-badge>
                            @endif
                        </div>
                        <ul class="mt-2 divide-y divide-slate-100">
                            @foreach ($checks as $check)
                                <li class="flex gap-3 py-2">
                                    <i class='bx {{ $statusIcon[$check['status']][0] }} {{ $statusIcon[$check['status']][1] }} text-xl shrink-0 mt-0.5' aria-hidden="true"></i>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800">{{ $check['label'] }}</p>
                                        <p class="text-sm text-slate-600 mt-0.5 break-words">{{ $check['message'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Rincian --}}
    <div class="mt-8 space-y-4">
        <h2 class="text-lg font-bold text-slate-900">Rincian pemeriksaan</h2>

        @include('articles.partials.detail-headings', ['headings' => $report['headings']])
        @include('articles.partials.detail-keywords', ['keyword' => $report['keyword'], 'secondary' => $report['secondary'], 'stateLabel' => $stateLabel])
        @include('articles.partials.detail-links', ['links' => $report['links'], 'linkTone' => $linkTone])
        @include('articles.partials.detail-meta', ['meta' => $report['meta'], 'article' => $article])
        @if ($article->similarity_status === 'done')
            @include('articles.partials.detail-similarity', ['sim' => $sim])
        @endif
    </div>
@endsection
