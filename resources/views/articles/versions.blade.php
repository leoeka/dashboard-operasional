@extends('layouts.app')
@section('title', 'Riwayat versi · ' . $article->title)

@section('content')
    <x-page-header title="Riwayat versi">
        <x-slot:subtitle>{{ $article->title }} · disimpan maksimal {{ config('article_seo.max_versions') }} versi terakhir</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.show', $article) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke laporan</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="space-y-4">
            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Bandingkan dua versi</p>
                <form method="GET" class="mt-3 space-y-3">
                    @foreach (['a' => 'Versi lama', 'b' => 'Versi baru'] as $param => $label)
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">{{ $label }}</label>
                            <select name="{{ $param }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                @foreach ($versions as $i => $version)
                                    @php($default = $param === 'b' ? 0 : min(1, $versions->count() - 1))
                                    <option value="{{ $version->id }}" @selected((int) request($param, $versions[$default]->id ?? 0) === $version->id)>
                                        Versi {{ $version->version }} · {{ \App\Support\LocalTime::format($version->created_at, 'd M H.i') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <button class="w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700" @disabled($versions->count() < 2)>Bandingkan</button>
                    @if ($versions->count() < 2)
                        <p class="text-xs text-slate-500">Baru ada satu versi. Versi baru tercatat setiap artikel disimpan dengan perubahan.</p>
                    @endif
                </form>
            </x-card>

            <x-card padding="p-0" class="overflow-hidden">
                <ul class="divide-y divide-slate-100">
                    @foreach ($versions as $version)
                        <li class="px-5 py-3.5">
                            <div class="flex items-center justify-between gap-3">
                                <a href="{{ route('articles.version', [$article, $version]) }}" class="font-semibold text-slate-900 hover:text-brand-700">Versi {{ $version->version }}</a>
                                @if ($version->score !== null)
                                    <x-badge :color="$version->score >= 85 ? 'emerald' : ($version->score >= 60 ? 'amber' : 'red')">Skor {{ $version->score }}</x-badge>
                                @endif
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">{{ \App\Support\LocalTime::format($version->created_at) }}{{ $version->user ? ' · ' . $version->user->name : '' }}</p>
                            @if ($version->note)
                                <p class="text-sm text-slate-700 mt-1">{{ $version->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>

        <div class="xl:col-span-2">
            @if (!$compare)
                <x-card>
                    <x-empty-state icon="bx-git-compare" title="Pilih dua versi untuk dibandingkan"
                        description="Perubahan judul, keyword, metadata, skor, dan isi artikel akan ditampilkan berdampingan." />
                </x-card>
            @else
                @php($o = $compare['old'])
                @php($n = $compare['new'])
                <x-card padding="p-5" class="mb-4">
                    <p class="font-semibold text-slate-900">Versi {{ $o->version }} → Versi {{ $n->version }}</p>
                    <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                        @foreach ([['Skor', $o->score, $n->score], ['Kata', $o->summary['words'] ?? 0, $n->summary['words'] ?? 0], ['Perlu review', $o->summary['review'] ?? 0, $n->summary['review'] ?? 0], ['Keyword utama', $o->summary['keyword_count'] ?? 0, $n->summary['keyword_count'] ?? 0]] as [$name, $before, $after])
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <p class="text-xs text-slate-500">{{ $name }}</p>
                                <p class="text-sm font-bold text-slate-900">{{ $before ?? '–' }} → {{ $after ?? '–' }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if ($compare['fields'])
                        <div class="mt-4 space-y-3">
                            @foreach ($compare['fields'] as $field => $pair)
                                <div>
                                    <p class="text-xs font-semibold text-slate-500">{{ $field }}</p>
                                    <p class="text-sm text-red-700 bg-red-50 rounded-lg px-3 py-1.5 mt-1 line-through decoration-red-300">{{ $pair['old'] ?: '(kosong)' }}</p>
                                    <p class="text-sm text-emerald-800 bg-emerald-50 rounded-lg px-3 py-1.5 mt-1">{{ $pair['new'] ?: '(kosong)' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Judul, keyword, dan metadata tidak berubah.</p>
                    @endif
                </x-card>

                <x-card padding="p-5">
                    @php($changes = collect($compare['diff'])->where('op', '!=', 'same')->count())
                    <p class="font-semibold text-slate-900">Perubahan isi <span class="font-normal text-sm text-slate-500">· {{ $changes }} blok berubah</span></p>
                    <p class="text-xs text-slate-500 mt-0.5">Hijau = ditambahkan, merah = dihapus. Blok yang diedit tampil sebagai dihapus lalu ditambahkan.</p>
                    <div class="mt-4 space-y-1.5" x-data="{ all: false }">
                        <button type="button" @click="all = !all" class="text-xs font-semibold text-brand-600" x-text="all ? 'Sembunyikan bagian yang tidak berubah' : 'Tampilkan juga bagian yang tidak berubah'"></button>
                        @foreach ($compare['diff'] as $block)
                            @php($isHeading = str_starts_with($block['type'], 'h'))
                            <div @if ($block['op'] === 'same') x-show="all" x-cloak @endif
                                class="rounded-lg px-3 py-2 text-sm {{ $block['op'] === 'added' ? 'bg-emerald-50 text-emerald-900 border-l-4 border-emerald-400' : ($block['op'] === 'removed' ? 'bg-red-50 text-red-900 border-l-4 border-red-300' : 'text-slate-600') }} {{ $isHeading ? 'font-semibold' : '' }}">
                                @if ($isHeading)<span class="text-[11px] font-bold opacity-60 mr-1">{{ strtoupper($block['type']) }}</span>@endif{{ $block['text'] }}
                            </div>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>
    </div>
@endsection
