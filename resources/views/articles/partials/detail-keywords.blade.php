<details class="group bg-white border border-slate-200 rounded-2xl" open>
    <summary class="flex items-center justify-between cursor-pointer list-none px-5 py-4">
        <span class="font-semibold text-slate-900">Keyword</span>
        <i class='bx bx-chevron-down text-xl text-slate-400 group-open:rotate-180 transition' aria-hidden="true"></i>
    </summary>
    <div class="px-5 pb-5 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div>
            <p class="text-sm font-semibold text-slate-800">Keyword utama</p>
            @if (!$keyword['keyword'])
                <p class="mt-2 text-sm text-slate-500">Belum diisi.</p>
            @else
                <p class="mt-1 text-sm text-slate-600">
                    <span class="font-semibold text-slate-900">"{{ $keyword['keyword'] }}"</span>
                    muncul {{ $keyword['count'] }}× · kepadatan {{ $keyword['density'] }}%
                    @if ($keyword['variations']) · {{ $keyword['variations'] }} kalimat memakai variasinya @endif
                </p>
                <div class="mt-3 rounded-xl border border-slate-200 divide-y divide-slate-100">
                    @foreach ($keyword['places'] as $place)
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-700">{{ $place['place'] }}</p>
                                @if (!empty($place['detail']))
                                    <p class="text-xs text-slate-500">{{ $place['detail'] }}</p>
                                @endif
                            </div>
                            <x-badge :color="$stateLabel[$place['state']][1]">{{ $stateLabel[$place['state']][0] }}</x-badge>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">"Variasi" = semua kata keyword ada tapi tidak berurutan persis. Tidak ada angka kepadatan universal; utamakan kalimat natural.</p>
            @endif
        </div>

        <div>
            <p class="text-sm font-semibold text-slate-800">Keyword turunan
                @if ($secondary['total'])
                    <span class="font-normal text-slate-500">· {{ $secondary['covered'] }} dari {{ $secondary['total'] }} tercakup</span>
                @endif
            </p>
            @if ($secondary['rows'] === [])
                <p class="mt-2 text-sm text-slate-500">Belum ada. Tambahkan lewat Edit artikel.</p>
            @else
                <div class="mt-3 rounded-xl border border-slate-200 divide-y divide-slate-100">
                    @foreach ($secondary['rows'] as $row)
                        <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-800">{{ $row['keyword'] }}
                                    @if ($row['source'] === 'saran')
                                        <span class="ml-1 text-[11px] font-semibold text-purple-600">saran</span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $row['count'] }}×{{ $row['variations'] ? ' · ' . $row['variations'] . ' variasi' : '' }}
                                    {{ $row['locations'] ? ' · di ' . implode(', ', $row['locations']) : '' }}
                                </p>
                            </div>
                            @php($tone = ['found' => ['Ada', 'emerald'], 'variant' => ['Variasi', 'blue'], 'missing' => ['Belum ada', 'amber']][$row['status']])
                            <x-badge :color="$tone[1]">{{ $tone[0] }}</x-badge>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</details>
