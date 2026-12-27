@extends('layouts.app')
@section('title', 'Riset Kompetitor · ' . $brand->name)

@php
    $number = fn ($value) => $value === null ? '–' : number_format((float) $value, 0, ',', '.');
    $analysis = $brand->competitor_analysis;
@endphp

@section('content')
    <x-page-header :title="'Riset Kompetitor · ' . $brand->name">
        <x-slot:subtitle>Data publik akun bisnis/kreator lain lewat koneksi {{ '@' . ($brand->ig_connected_username ?? '') }}. Akun pribadi tidak bisa diriset.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <x-card class="mb-6">
        <form method="POST" action="{{ route('instagram.competitors.store', $brand) }}" class="flex flex-col sm:flex-row gap-3 sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="username" class="block text-sm font-semibold text-slate-700 mb-1">Tambah kompetitor</label>
                <input id="username" name="username" value="{{ old('username') }}" required placeholder="username Instagram, contoh: baliwebagency"
                    class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                @error('username') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-plus' aria-hidden="true"></i> Tambah & muat data
            </button>
        </form>
    </x-card>

    {{-- DAFTAR KOMPETITOR: kartu per akun supaya tidak terpotong di layar kecil/zoom besar --}}
    <x-card class="mb-6">
        <h2 class="font-semibold text-slate-800 mb-4">Kompetitor ({{ $competitors->count() }}/{{ \App\Http\Controllers\InstagramCompetitorController::MAX_COMPETITORS }})</h2>
        @if ($competitors->isEmpty())
            <x-empty-state icon="bx-search-alt" title="Belum ada kompetitor" description="Tambahkan username akun pesaing untuk melihat followers, engagement, dan postingan teratas mereka." />
        @else
            <div class="space-y-4">
                @foreach ($competitors as $competitor)
                    @php
                        $s = $competitor->snapshot;
                        $top = collect($s['media'] ?? [])->sortByDesc(fn ($m) => ($m['likes'] ?? 0) + ($m['comments'] ?? 0))->first();
                        $stats = [
                            ['Followers', $number($s['followers'] ?? null)],
                            ['Postingan', $number($s['media_count'] ?? null)],
                            ['Rata-rata interaksi', $number($s['avg_interactions'] ?? null)],
                            ['Engagement', isset($s['engagement_rate']) ? str_replace('.', ',', (string) $s['engagement_rate']) . '%' : '–'],
                        ];
                    @endphp
                    <div class="rounded-2xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 break-words">{{ '@' . $competitor->username }}</p>
                                @if ($s)
                                    <p class="text-xs text-slate-500 break-words">{{ $s['name'] ?? '' }} · diperbarui {{ \App\Support\LocalTime::format($competitor->fetched_at) }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST" action="{{ route('instagram.competitors.refresh', [$brand, $competitor]) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        <i class='bx bx-refresh' aria-hidden="true"></i> Perbarui
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('instagram.competitors.destroy', [$brand, $competitor]) }}" onsubmit="return confirm('Hapus kompetitor ini dari daftar?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center min-h-9 px-3 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </div>

                        @if ($competitor->fetch_error)
                            <p class="mt-3 px-3 py-2 rounded-lg bg-red-50 text-xs text-red-700">{{ $competitor->fetch_error }}</p>
                        @endif

                        @if ($s)
                            <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                                @foreach ($stats as [$label, $value])
                                    <div class="rounded-xl bg-slate-50 px-3 py-2">
                                        <p class="text-lg font-bold text-slate-900 tabular-nums">{{ $value }}</p>
                                        <p class="text-xs text-slate-500">{{ $label }}</p>
                                    </div>
                                @endforeach
                            </div>

                            @if ($top)
                                <div class="mt-4">
                                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Postingan teratas</p>
                                    <p class="text-sm text-slate-700 leading-relaxed break-words">{{ \Illuminate\Support\Str::limit($top['caption'] ?: '(tanpa caption)', 220) }}</p>
                                    <p class="text-xs text-slate-500 mt-1">
                                        {{ $top['type'] }} · {{ $number($top['likes']) }} like · {{ $number($top['comments']) }} komentar
                                        @if ($top['permalink']) · <a href="{{ $top['permalink'] }}" target="_blank" rel="noopener" class="text-brand-600 hover:underline">Buka di Instagram</a> @endif
                                    </p>
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 mt-3">Engagement = rata-rata (like + komentar) dari {{ \App\Services\Instagram\CompetitorResearch::MEDIA_LIMIT }} postingan terakhir dibagi jumlah followers.</p>
        @endif
    </x-card>

    {{-- ANALISA CLAUDE --}}
    <x-card>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <h2 class="font-semibold text-slate-800">Analisa Claude</h2>
                <p class="text-xs text-slate-500">
                    @if ($brand->competitor_analyzed_at)
                        Terakhir dianalisa {{ \App\Support\LocalTime::format($brand->competitor_analyzed_at) }}.
                    @else
                        Claude membandingkan pola konten kompetitor dan memberi ide untuk brand ini.
                    @endif
                </p>
            </div>
            <form method="POST" action="{{ route('instagram.competitors.analyze', $brand) }}" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <button type="submit" :disabled="busy" @disabled($competitors->whereNotNull('snapshot')->isEmpty())
                    class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition disabled:opacity-60">
                    <i class='bx bx-brain' aria-hidden="true"></i> <span x-text="busy ? 'Menganalisa... (±30 detik)' : 'Analisa dengan Claude'">Analisa dengan Claude</span>
                </button>
            </form>
        </div>

        @if ($analysis)
            <div class="space-y-6">
                {{-- Kesimpulan + peluang --}}
                @if (filled($analysis['summary'] ?? null) || !empty($analysis['insights']))
                    <section class="rounded-2xl bg-brand-50/60 border border-brand-100 p-4">
                        <h3 class="text-sm font-semibold text-slate-800 mb-2">Kesimpulan</h3>
                        @if (filled($analysis['summary'] ?? null))
                            <p class="text-sm text-slate-700 leading-relaxed max-w-3xl break-words">{{ \Illuminate\Support\Str::limit($analysis['summary'], 600) }}</p>
                        @endif
                        @if (!empty($analysis['insights']))
                            <ul class="mt-3 space-y-1.5 max-w-3xl">
                                @foreach ($analysis['insights'] as $insight)
                                    <li class="flex gap-2 text-sm text-slate-700 leading-relaxed">
                                        <i class='bx bx-check-circle text-brand-600 mt-0.5 shrink-0' aria-hidden="true"></i>
                                        <span class="break-words">{{ $insight }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif

                {{-- Per kompetitor --}}
                @if (!empty($analysis['competitors']))
                    <section>
                        <h3 class="text-sm font-semibold text-slate-800 mb-2">Pola konten kompetitor</h3>
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                            @foreach ($analysis['competitors'] as $row)
                                <div class="rounded-2xl border border-slate-200 p-4 text-sm">
                                    <p class="font-semibold text-slate-800 mb-3">{{ '@' . $row['username'] }}</p>
                                    @if ($row['themes'])
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Tema</p>
                                        <div class="flex flex-wrap gap-1.5 mb-3">
                                            @foreach (array_slice($row['themes'], 0, 6) as $theme)
                                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ \Illuminate\Support\Str::limit($theme, 60) }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @if ($row['best_format'])
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Format terkuat</p>
                                        <p class="text-slate-700 leading-relaxed mb-3 break-words">{{ \Illuminate\Support\Str::limit($row['best_format'], 280) }}</p>
                                    @endif
                                    @if ($row['style'])
                                        <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1">Gaya hook & caption</p>
                                        <p class="text-slate-700 leading-relaxed break-words">{{ \Illuminate\Support\Str::limit($row['style'], 280) }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Ide konten --}}
                @if (!empty($analysis['ideas']))
                    <section>
                        <h3 class="text-sm font-semibold text-slate-800 mb-2">Ide konten untuk {{ $brand->name }}</h3>
                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                            @foreach ($analysis['ideas'] as $idea)
                                <div class="rounded-2xl border border-slate-200 p-4 flex flex-col">
                                    <div class="flex items-start justify-between gap-3 mb-2">
                                        <p class="text-sm font-semibold text-slate-800 leading-snug break-words">{{ \Illuminate\Support\Str::limit($idea['topic'], 140) }}</p>
                                        <x-badge color="purple" class="shrink-0">{{ \App\Models\InstagramContentDraft::FORMATS[$idea['format']] ?? $idea['format'] }}</x-badge>
                                    </div>
                                    @if ($idea['hook'])
                                        <p class="text-sm text-slate-700 leading-relaxed break-words"><span class="text-xs font-semibold text-slate-500">Hook:</span> “{{ \Illuminate\Support\Str::limit($idea['hook'], 200) }}”</p>
                                    @endif
                                    @if ($idea['why'])
                                        <p class="text-xs text-slate-500 leading-relaxed mt-2 break-words">{{ \Illuminate\Support\Str::limit($idea['why'], 260) }}</p>
                                    @endif
                                    <form method="POST" action="{{ route('instagram.drafts.generate', $brand) }}" class="mt-auto pt-3" x-data="{ busy: false }" @submit="busy = true">
                                        @csrf
                                        <input type="hidden" name="format" value="{{ $idea['format'] }}">
                                        <input type="hidden" name="topic" value="{{ \Illuminate\Support\Str::limit($idea['topic'], 250, '') }}">
                                        <input type="hidden" name="notes" value="{{ \Illuminate\Support\Str::limit('Ide dari riset kompetitor. Usulan hook: ' . $idea['hook'], 1000, '') }}">
                                        <button type="submit" :disabled="busy" class="inline-flex items-center gap-1 min-h-9 px-3 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                                            <i class='bx bx-edit' aria-hidden="true"></i> <span x-text="busy ? 'Membuat draf...' : 'Jadikan draf'">Jadikan draf</span>
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </x-card>
@endsection
