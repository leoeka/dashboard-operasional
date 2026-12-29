@extends('layouts.app')
@section('title', 'Artikel SEO Checker')

@section('content')
    <x-page-header title="Artikel SEO Checker">
        <x-slot:subtitle>Cek artikel sebelum publish: struktur heading, keyword, link, metadata, dan kemiripan dengan konten lain di internet.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.briefs.create') }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                <i class='bx bx-list-ul text-lg' aria-hidden="true"></i> Buat Brief & Outline
            </a>
            <a href="{{ route('articles.create') }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-plus text-lg' aria-hidden="true"></i> Cek Artikel Baru
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            <form method="GET" class="flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, keyword, atau website…"
                    class="flex-1 min-h-11 rounded-xl border border-slate-300 px-4 text-sm focus:border-brand-500 focus:ring-brand-500">
                <button class="min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Cari</button>
            </form>

            @if ($articles->isEmpty())
                <x-card>
                    <x-empty-state icon="bx-file-find" title="Belum ada artikel"
                        description="Tempel artikel yang akan dipublikasikan, atau ambil dari URL artikel yang sudah terbit. Sistem langsung memeriksa heading, keyword, link, dan metadatanya.">
                        <a href="{{ route('articles.create') }}"
                            class="mt-4 inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                            <i class='bx bx-plus text-lg' aria-hidden="true"></i> Cek Artikel Baru
                        </a>
                    </x-empty-state>
                </x-card>
            @else
                <div class="space-y-3">
                    @foreach ($articles as $article)
                        @php($summary = $article->last_report['summary'] ?? null)
                        <a href="{{ route('articles.show', $article) }}" class="block">
                            <x-card padding="p-5" class="hover:border-brand-300 transition">
                                <div class="flex items-start gap-4">
                                    <div class="shrink-0 w-14 h-14 rounded-2xl flex flex-col items-center justify-center
                                        {{ ['emerald' => 'bg-emerald-50 text-emerald-700', 'amber' => 'bg-amber-50 text-amber-700', 'red' => 'bg-red-50 text-red-700', 'slate' => 'bg-slate-100 text-slate-500'][$article->scoreColor()] }}">
                                        <span class="text-lg font-bold leading-none">{{ $article->last_score ?? '–' }}</span>
                                        <span class="text-[10px] font-semibold uppercase tracking-wide">skor</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-slate-900 leading-snug">{{ $article->title }}</p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ $article->website ?: 'Website belum diisi' }}
                                            &middot; {{ config('article_seo.profiles.' . $article->profileKey() . '.label') }}
                                            @if ($article->main_keyword)
                                                &middot; keyword: <span class="text-slate-700">{{ $article->main_keyword }}</span>
                                            @endif
                                        </p>
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            @if ($summary)
                                                @if ($summary['review'] > 0)
                                                    <x-badge color="amber">{{ $summary['review'] }} perlu review</x-badge>
                                                @else
                                                    <x-badge color="emerald">Checklist terpenuhi</x-badge>
                                                @endif
                                            @endif
                                            @if ($article->isCheckingSimilarity())
                                                <x-badge color="blue">Cek kemiripan berjalan</x-badge>
                                            @endif
                                            <span class="text-xs text-slate-400 self-center">Diubah {{ \App\Support\LocalTime::format($article->updated_at) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </x-card>
                        </a>
                    @endforeach
                </div>
                <div>{{ $articles->links() }}</div>
            @endif
        </div>

        <div class="space-y-4">
            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Brief & outline terbaru</p>
                <p class="text-sm text-slate-500 mt-0.5">Kerangka artikel dari keyword dan search intent, dibuat Claude.</p>
                @forelse ($briefs as $brief)
                    <a href="{{ route('articles.briefs.show', $brief) }}" class="mt-3 block rounded-xl border border-slate-200 px-4 py-3 hover:border-brand-300 transition">
                        <p class="text-sm font-semibold text-slate-800">{{ $brief->main_keyword }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $brief->intentLabel() }}{{ $brief->article ? ' · sudah jadi artikel' : '' }}</p>
                    </a>
                @empty
                    <p class="mt-3 text-sm text-slate-500">Belum ada brief.</p>
                @endforelse
            </x-card>

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Cara kerja singkat</p>
                <ol class="mt-2 space-y-2 text-sm text-slate-600 list-decimal pl-5">
                    <li>Buat brief (opsional) atau langsung tempel artikel.</li>
                    <li>Isi keyword utama dan keyword turunan.</li>
                    <li>Simpan: checklist langsung keluar.</li>
                    <li>Klik <b>Cek status link</b> dan <b>Cek kemiripan</b>.</li>
                    <li>Perbaiki poin "perlu review", simpan lagi. Setiap simpan tercatat sebagai versi.</li>
                </ol>
                <p class="mt-3 text-xs text-slate-500">Skor adalah checklist editorial, bukan jaminan ranking. Editor tetap membaca artikel sebelum publish.</p>
            </x-card>
        </div>
    </div>
@endsection
