@php
    $labels = $sim['assessment']['labels'] ?? [];
    $labelStyle = ['umum' => ['Frasa umum', 'slate'], 'kutipan' => ['Kutipan, sebut sumber', 'blue'], 'tulis_ulang' => ['Sebaiknya ditulis ulang', 'amber']];
    $titles = collect($sim['sources'] ?? [])->pluck('title', 'url');
@endphp
<details class="group bg-white border border-slate-200 rounded-2xl" open>
    <summary class="flex items-center justify-between cursor-pointer list-none px-5 py-4">
        <span class="font-semibold text-slate-900">Kemiripan konten
            <span class="ml-2 text-sm font-normal text-slate-500">{{ $sim['overall_percent'] ?? 0 }}% · {{ count($sim['sources'] ?? []) }} sumber</span>
        </span>
        <i class='bx bx-chevron-down text-xl text-slate-400 group-open:rotate-180 transition' aria-hidden="true"></i>
    </summary>
    <div class="px-5 pb-5 space-y-5">
        @if (!empty($sim['assessment']['summary']))
            <div class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <p class="text-xs font-semibold text-slate-500 mb-1">Penilaian Claude</p>
                {{ $sim['assessment']['summary'] }}
            </div>
        @endif

        <div>
            <p class="text-sm font-semibold text-slate-800">Sumber yang mirip</p>
            @if (empty($sim['sources']))
                <p class="mt-1 text-sm text-slate-500">Tidak ditemukan halaman lain yang memuat kalimat artikel ini.</p>
            @else
                <div class="mt-2 rounded-xl border border-slate-200 divide-y divide-slate-100">
                    @foreach ($sim['sources'] as $source)
                        <div class="flex items-center gap-3 px-4 py-2.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $source['url'] }}" target="_blank" rel="noopener nofollow" class="text-sm text-blue-700 hover:underline break-words">{{ $source['title'] }}</a>
                                <p class="text-xs text-slate-500 break-all">{{ $source['url'] }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-bold text-slate-900">{{ $source['percent'] }}%</p>
                                <p class="text-xs text-slate-500">{{ $source['matched_sentences'] }} kalimat</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if (!empty($sim['passages']))
            <div>
                <p class="text-sm font-semibold text-slate-800">Kalimat yang cocok</p>
                <div class="mt-2 space-y-2">
                    @foreach ($sim['passages'] as $i => $passage)
                        <div class="rounded-xl border border-slate-200 px-4 py-3">
                            <p class="text-sm text-slate-800">"{{ $passage['text'] }}"</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span>{{ $passage['percent'] }}% cocok dengan {{ $titles[$passage['source_url']] ?? parse_url($passage['source_url'], PHP_URL_HOST) }}</span>
                                @if (isset($labels[$i]))
                                    <x-badge :color="$labelStyle[$labels[$i]['label']][1]">{{ $labelStyle[$labels[$i]['label']][0] }}</x-badge>
                                    <span>{{ $labels[$i]['reason'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (!empty($sim['notes']))
            <ul class="text-xs text-slate-500 list-disc pl-5">
                @foreach ($sim['notes'] as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        @endif

        <p class="text-xs text-slate-500">Persentase dihitung dari potongan 5 kata yang sama dengan halaman yang ditemukan lewat Google ({{ count($sim['sampled_sentences'] ?? []) }} kalimat dicari). Hasil ini indikasi: kalimat umum, istilah teknis, dan kutipan wajar muncul di banyak tempat. Keputusan akhir tetap di editor.</p>
    </div>
</details>
