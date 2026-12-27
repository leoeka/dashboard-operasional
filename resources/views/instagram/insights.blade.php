@extends('layouts.app')
@section('title', 'Statistik Instagram · ' . $brand->name)

@php
    $number = fn ($value) => $value === null ? '–' : number_format((int) $value, 0, ',', '.');
@endphp

@section('content')
    <x-page-header :title="'Statistik Instagram · ' . $brand->name">
        <x-slot:subtitle>
            {{ '@' . ($brand->ig_connected_username ?? $brand->ig_user_id) }}
            @if ($overview)
                · Data diambil {{ \App\Support\LocalTime::format($overview['fetched_at']) }} (disimpan {{ \App\Services\Instagram\InstagramInsights::CACHE_MINUTES }} menit)
            @endif
        </x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
            <a href="{{ route('instagram.insights', [$brand, 'refresh' => 1]) }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-refresh' aria-hidden="true"></i> Ambil data terbaru
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($error)
        <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ $error }}</div>
    @endif

    @if ($overview)
        @php $profile = $overview['profile']; @endphp

        <x-card class="mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                @if ($profile['picture'])
                    <img src="{{ $profile['picture'] }}" alt="" class="w-16 h-16 rounded-full object-cover border border-slate-200" referrerpolicy="no-referrer">
                @endif
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-800">{{ $profile['name'] ?: '@' . $profile['username'] }}</p>
                    <p class="text-sm text-slate-500">{{ '@' . $profile['username'] }}</p>
                    @if ($profile['biography'])
                        <p class="text-sm text-slate-600 mt-1 whitespace-pre-line">{{ $profile['biography'] }}</p>
                    @endif
                </div>
                <div class="grid grid-cols-3 gap-4 text-center">
                    <div><p class="text-xl font-bold text-slate-900">{{ $number($profile['followers']) }}</p><p class="text-xs text-slate-500">Followers</p></div>
                    <div><p class="text-xl font-bold text-slate-900">{{ $number($profile['follows']) }}</p><p class="text-xs text-slate-500">Following</p></div>
                    <div><p class="text-xl font-bold text-slate-900">{{ $number($profile['media_count']) }}</p><p class="text-xs text-slate-500">Postingan</p></div>
                </div>
            </div>
        </x-card>

        @php
            $media = collect($overview['media']);
            $o = $outliers ?? ['median' => null, 'label' => 'jangkauan', 'items' => []];
            $sort = request('sort') === 'top' ? 'top' : 'latest';
            if ($sort === 'top') {
                $media = $media->sortByDesc(fn ($m) => $o['items'][$m['id']]['value'] ?? -1)->values();
            }
            $topCount = collect($o['items'])->where('tag', 'top')->count();
            $lowCount = collect($o['items'])->where('tag', 'low')->count();
            $avgInteractions = $media->isEmpty() ? null : $media->avg(fn ($m) => ($m['likes'] ?? 0) + ($m['comments'] ?? 0) + ($m['metrics']['saved'] ?? 0) + ($m['metrics']['shares'] ?? 0));
            $tiles = [
                [ucfirst($o['label']) . ' normal akun', $number($o['median']), 'Angka tengah dari ' . $media->count() . ' postingan terakhir', 'bx-target-lock', 'text-brand-600'],
                ['Postingan bagus', $o['median'] !== null ? $topCount : '–', '🔥 Dua kali lipat dari normal atau lebih', 'bx-trending-up', 'text-emerald-600'],
                ['Postingan kurang', $o['median'] !== null ? $lowCount : '–', '⚠️ Kurang dari setengah normal', 'bx-trending-down', 'text-amber-600'],
                ['Rata-rata interaksi', $avgInteractions === null ? '–' : number_format($avgInteractions, 1, ',', '.'), 'Like + komentar + simpan + bagikan per postingan', 'bx-heart', 'text-rose-500'],
            ];
            // Label performa dengan kata-kata, bukan angka kali.
            $performance = function (?array $row) {
                if (!$row || $row['ratio'] === null) {
                    return null;
                }
                $r = $row['ratio'];

                return match (true) {
                    $r >= 2 => ['🔥 Jauh di atas biasanya', 'bg-emerald-600 text-white'],
                    $r >= 1.2 => ['Di atas biasanya', 'bg-emerald-100 text-emerald-800'],
                    $r > 0.8 => ['Sesuai biasanya', 'bg-slate-100 text-slate-700'],
                    $r > 0.5 => ['Sedikit di bawah biasanya', 'bg-amber-50 text-amber-800'],
                    default => ['⚠️ Jauh di bawah biasanya', 'bg-amber-100 text-amber-800'],
                };
            };
        @endphp

        {{-- Ringkasan angka --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach ($tiles as [$label, $value, $hint, $icon, $color])
                <x-card>
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-semibold text-slate-500">{{ $label }}</p>
                        <i class='bx {{ $icon }} {{ $color }} text-lg' aria-hidden="true"></i>
                    </div>
                    <p class="text-2xl font-bold text-slate-900 tabular-nums mt-1">{{ $value }}</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $hint }}</p>
                </x-card>
            @endforeach
        </div>

        <x-card>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                <div>
                    <h2 class="font-semibold text-slate-800">Postingan terakhir</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $media->count() }} postingan terbaru · label performa membandingkan {{ $o['label'] }} tiap postingan dengan {{ $o['label'] }} normal akun{{ $o['median'] !== null ? ' (' . $number($o['median']) . ')' : '' }}.</p>
                </div>
                <div class="inline-flex rounded-xl border border-slate-200 p-1 text-xs font-semibold self-start sm:self-auto">
                    <a href="{{ route('instagram.insights', $brand) }}" class="px-3 py-1.5 rounded-lg {{ $sort === 'latest' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">Terbaru</a>
                    <a href="{{ route('instagram.insights', [$brand, 'sort' => 'top']) }}" class="px-3 py-1.5 rounded-lg {{ $sort === 'top' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">Performa terbaik</a>
                </div>
            </div>

            @if ($media->isEmpty())
                <x-empty-state icon="bx-image" title="Belum ada postingan" description="Akun ini belum punya postingan yang bisa dibaca." />
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
                    @foreach ($media as $item)
                        @php
                            $row = $o['items'][$item['id']] ?? null;
                            $m = $item['metrics'] ?? [];
                            $small = [
                                ['bx-heart', 'Like', $item['likes']],
                                ['bx-message-rounded', 'Komentar', $item['comments']],
                                ['bx-bookmark', 'Disimpan', $m['saved'] ?? null],
                                ['bx-share', 'Dibagikan', $m['shares'] ?? null],
                            ];
                        @endphp
                        <article class="rounded-2xl border p-4 flex flex-col gap-3
                            {{ ($row['tag'] ?? null) === 'top' ? 'border-emerald-200 bg-emerald-50/40' : (($row['tag'] ?? null) === 'low' ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200') }}">
                            <div class="flex items-start gap-3">
                                @if ($item['image'])
                                    <img src="{{ $item['image'] }}" alt="" class="w-16 h-16 rounded-xl object-cover border border-slate-200 shrink-0" referrerpolicy="no-referrer">
                                @else
                                    <span class="w-16 h-16 rounded-xl bg-slate-100 flex items-center justify-center shrink-0"><i class='bx bx-video text-2xl text-slate-400' aria-hidden="true"></i></span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-slate-800 leading-snug line-clamp-2 break-words">{{ \Illuminate\Support\Str::limit($item['caption'] ?: '(tanpa caption)', 160) }}</p>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        <span class="font-semibold">{{ $item['type'] ?? '' }}</span>
                                        @if ($item['timestamp']) · {{ \Illuminate\Support\Carbon::parse($item['timestamp'])->timezone(config('finance.timezone', 'Asia/Makassar'))->locale('id')->translatedFormat('d M Y') }} @endif
                                        @if ($item['permalink']) · <a href="{{ $item['permalink'] }}" target="_blank" rel="noopener" class="text-brand-600 hover:underline">Buka</a> @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-end justify-between gap-3">
                                <div>
                                    <p class="text-[11px] text-slate-500">Jangkauan</p>
                                    <p class="text-xl font-bold text-slate-900 tabular-nums leading-tight">{{ $number($m['reach'] ?? null) }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $number($m['views'] ?? null) }} tayangan</p>
                                </div>
                                @if ($perfLabel = $performance($row))
                                    <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold text-right {{ $perfLabel[1] }}"
                                        title="{{ ucfirst($o['label']) }} normal akun: {{ $number($o['median']) }}">{{ $perfLabel[0] }}</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-4 gap-2 pt-3 border-t border-slate-100">
                                @foreach ($small as [$icon, $label, $value])
                                    <div class="text-center" title="{{ $label }}">
                                        <i class='bx {{ $icon }} text-slate-400' aria-hidden="true"></i>
                                        <p class="text-sm font-semibold text-slate-800 tabular-nums">{{ $number($value) }}</p>
                                        <p class="text-[10px] text-slate-500">{{ $label }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-500 mt-4">"–" berarti Instagram tidak menyediakan angka itu untuk jenis postingan tersebut.</p>
            @endif
        </x-card>

        {{-- POLA KONTEN AKUN (analisa outlier) --}}
        @php $perf = $brand->performance_analysis; @endphp
        <x-card class="mt-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-semibold text-slate-800">Pola konten akun ini</h2>
                    <p class="text-xs text-slate-500">
                        @if ($brand->performance_analyzed_at)
                            Terakhir disimpulkan {{ \App\Support\LocalTime::format($brand->performance_analyzed_at) }} · {{ $perf['metric'] ?? 'jangkauan' }} normal akun saat itu {{ $number($perf['median'] ?? null) }}.
                        @else
                            Claude membaca postingan yang performanya bagus dan yang kurang, lalu menyimpulkan apa yang berhasil di akun ini.
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('instagram.insights.analyze', $brand) }}" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button type="submit" :disabled="busy" @disabled(!$outliers || $outliers['median'] === null)
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition disabled:opacity-60">
                        <i class='bx bx-brain' aria-hidden="true"></i> <span x-text="busy ? 'Menyimpulkan... (±20 detik)' : 'Simpulkan pola (Claude)'">Simpulkan pola (Claude)</span>
                    </button>
                </form>
            </div>

            @if ($perf)
                @if (filled($perf['summary'] ?? null))
                    <p class="text-sm text-slate-700 leading-relaxed max-w-3xl mb-4">{{ $perf['summary'] }}</p>
                @endif
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach ([
                        ['working', 'Yang berhasil', 'bx-trending-up', 'text-emerald-600'],
                        ['not_working', 'Kurang berhasil', 'bx-trending-down', 'text-amber-600'],
                        ['recommendations', 'Saran rencana berikutnya', 'bx-bulb', 'text-brand-600'],
                    ] as [$key, $title, $icon, $color])
                        <div class="rounded-2xl border border-slate-200 p-4">
                            <p class="text-sm font-semibold text-slate-800 mb-2 flex items-center gap-1.5"><i class='bx {{ $icon }} {{ $color }}' aria-hidden="true"></i> {{ $title }}</p>
                            @if (!empty($perf[$key]))
                                <ul class="space-y-1.5">
                                    @foreach ($perf[$key] as $point)
                                        <li class="text-sm text-slate-700 leading-relaxed flex gap-2"><span class="text-slate-400">•</span><span class="break-words">{{ $point }}</span></li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-slate-400">–</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    @endif
@endsection
