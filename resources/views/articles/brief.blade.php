@extends('layouts.app')
@section('title', 'Brief · ' . $brief->main_keyword)

@php
    $content = $brief->brief ?? [];
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
@endphp

@section('content')
    <x-page-header :title="'Brief: ' . $brief->main_keyword">
        <x-slot:subtitle>{{ $brief->intentLabel() }}{{ $brief->website ? ' · ' . $brief->website : '' }} · dibuat {{ \App\Support\LocalTime::format($brief->created_at) }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali</a>
            <form method="POST" action="{{ route('articles.briefs.to-article', $brief) }}">
                @csrf
                <button class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    <i class='bx bx-edit-alt'></i> {{ $brief->article ? 'Buka artikelnya' : 'Mulai tulis artikel dari brief ini' }}
                </button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
        Hasil AI adalah draf. Penulis wajib meninjau: pastikan heading sesuai kebutuhan pembaca, dan cek ulang data atau klaim apa pun.
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <form method="POST" action="{{ route('articles.briefs.update', $brief) }}" class="xl:col-span-2 space-y-6">
            @csrf @method('PUT')
            <x-card padding="p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-semibold text-slate-900">Outline</p>
                    <span class="text-xs text-slate-500">Format: <code># H1</code>, <code>## H2</code>, <code>### H3</code>, <code>- poin</code></span>
                </div>
                <textarea name="outline_text" rows="22" class="mt-3 {{ $input }} font-mono text-[13px] leading-relaxed">{{ old('outline_text', $brief->outlineText()) }}</textarea>
            </x-card>

            <x-card padding="p-5" class="space-y-4">
                <p class="font-semibold text-slate-900">Metadata usulan</p>
                <div><label class="{{ $label }}">Meta title</label><input type="text" name="meta_title" value="{{ old('meta_title', $content['meta_title'] ?? '') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}">Meta description</label><textarea name="meta_description" rows="2" class="{{ $input }}">{{ old('meta_description', $content['meta_description'] ?? '') }}</textarea></div>
                <div><label class="{{ $label }}">Slug</label><input type="text" name="slug" value="{{ old('slug', $content['slug'] ?? '') }}" class="{{ $input }}"></div>
                <div><label class="{{ $label }}">Catatan untuk penulis</label><textarea name="notes_for_writer" rows="3" class="{{ $input }}">{{ old('notes_for_writer', $content['notes_for_writer'] ?? '') }}</textarea></div>
                <button class="min-h-11 rounded-xl bg-slate-800 px-5 text-sm font-semibold text-white hover:bg-slate-900">Simpan brief</button>
            </x-card>
        </form>

        <div class="space-y-4">
            <x-card padding="p-5" class="space-y-3 text-sm">
                @if (!empty($content['intent_summary']))
                    <div><p class="text-xs font-semibold text-slate-500">Yang dicari pembaca</p><p class="text-slate-800 mt-0.5">{{ $content['intent_summary'] }}</p></div>
                @endif
                @if (!empty($content['angle']))
                    <div><p class="text-xs font-semibold text-slate-500">Sudut pandang</p><p class="text-slate-800 mt-0.5">{{ $content['angle'] }}</p></div>
                @endif
                @if (!empty($content['word_count_target']))
                    <div><p class="text-xs font-semibold text-slate-500">Target panjang</p><p class="text-slate-800 mt-0.5">± {{ $content['word_count_target'] }} kata</p></div>
                @endif
                <div><p class="text-xs font-semibold text-slate-500">Target pembaca</p><p class="text-slate-800 mt-0.5">{{ $brief->audience }}</p></div>
            </x-card>

            @foreach ([['title_options', 'Opsi judul'], ['must_cover', 'Wajib dibahas'], ['faq', 'Pertanyaan pembaca (FAQ)']] as [$key, $title])
                @if (!empty($content[$key]))
                    <x-card padding="p-5">
                        <p class="font-semibold text-slate-900">{{ $title }}</p>
                        <ul class="mt-2 space-y-1.5 text-sm text-slate-700 list-disc pl-5">
                            @foreach ($content[$key] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </x-card>
                @endif
            @endforeach

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Keyword</p>
                <p class="text-xs font-semibold text-slate-500 mt-3">Dari tim</p>
                <p class="text-sm text-slate-800">{{ implode(', ', $brief->secondary_keywords ?? []) ?: '–' }}</p>
                <p class="text-xs font-semibold text-slate-500 mt-3">Saran otomatis (Claude)</p>
                <p class="text-sm text-slate-800">{{ implode(', ', $content['suggested_secondary_keywords'] ?? []) ?: '–' }}</p>
                <p class="mt-2 text-xs text-slate-500">Saat dijadikan artikel, keduanya dipisah supaya jelas mana target tim dan mana saran.</p>
            </x-card>

            <form method="POST" action="{{ route('articles.briefs.destroy', $brief) }}" onsubmit="return confirm('Hapus brief ini?')">
                @csrf @method('DELETE')
                <button class="w-full min-h-11 rounded-xl px-4 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus brief</button>
            </form>
        </div>
    </div>
@endsection
