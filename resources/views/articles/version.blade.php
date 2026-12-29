@extends('layouts.app')
@section('title', 'Versi ' . $version->version . ' · ' . $article->title)

@section('content')
    <x-page-header :title="'Versi ' . $version->version . ': ' . $version->title">
        <x-slot:subtitle>{{ \App\Support\LocalTime::format($version->created_at) }}{{ $version->user ? ' · ' . $version->user->name : '' }}{{ $version->note ? ' · ' . $version->note : '' }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.versions', $article) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke riwayat</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <x-card padding="p-6" class="xl:col-span-2 ">
            {{-- HTML sudah dibersihkan HtmlSanitizer saat disimpan; dibersihkan lagi di sini untuk berjaga-jaga. --}}
            <div class="article-editor text-[15px] leading-relaxed text-slate-800">{!! app(\App\Services\Article\HtmlSanitizer::class)->clean($version->content_html) !!}</div>
        </x-card>
        <x-card padding="p-5" class="space-y-3 text-sm h-fit">
            <div><p class="text-xs font-semibold text-slate-500">Skor saat itu</p><p class="text-slate-900">{{ $version->score ?? '–' }}</p></div>
            <div><p class="text-xs font-semibold text-slate-500">Keyword utama</p><p class="text-slate-900">{{ $version->main_keyword ?: '–' }}</p></div>
            <div><p class="text-xs font-semibold text-slate-500">Keyword turunan</p><p class="text-slate-900">{{ implode(', ', $version->secondaryKeywords()) ?: '–' }}</p></div>
            <div><p class="text-xs font-semibold text-slate-500">Meta title</p><p class="text-slate-900">{{ $version->meta_title ?: '–' }}</p></div>
            <div><p class="text-xs font-semibold text-slate-500">Meta description</p><p class="text-slate-900">{{ $version->meta_description ?: '–' }}</p></div>
            <div><p class="text-xs font-semibold text-slate-500">Slug</p><p class="text-slate-900 break-all">{{ $version->slug ?: '–' }}</p></div>
        </x-card>
    </div>

    <style>
        .article-editor h1 { font-size: 1.6rem; font-weight: 700; margin: 1rem 0 .5rem; }
        .article-editor h2 { font-size: 1.3rem; font-weight: 700; margin: 1.2rem 0 .4rem; }
        .article-editor h3 { font-size: 1.1rem; font-weight: 700; margin: 1rem 0 .3rem; }
        .article-editor p { margin: .5rem 0; }
        .article-editor ul { list-style: disc; padding-left: 1.5rem; }
        .article-editor ol { list-style: decimal; padding-left: 1.5rem; }
        .article-editor a { color: #4f46e5; text-decoration: underline; }
        .article-editor img { max-width: 100%; height: auto; }
    </style>
@endsection
