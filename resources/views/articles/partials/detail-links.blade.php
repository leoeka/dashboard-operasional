<details class="group bg-white border border-slate-200 rounded-2xl">
    <summary class="flex items-center justify-between cursor-pointer list-none px-5 py-4">
        <span class="font-semibold text-slate-900">Link
            <span class="ml-2 text-sm font-normal text-slate-500">{{ count($links['internal']) }} internal · {{ count($links['external']) }} eksternal</span>
        </span>
        <i class='bx bx-chevron-down text-xl text-slate-400 group-open:rotate-180 transition' aria-hidden="true"></i>
    </summary>
    <div class="px-5 pb-5 space-y-5">
        @foreach (['internal' => 'Link internal', 'external' => 'Link eksternal'] as $type => $title)
            <div>
                <p class="text-sm font-semibold text-slate-800">{{ $title }}</p>
                @if ($links[$type] === [])
                    <p class="mt-1 text-sm text-slate-500">Tidak ada.</p>
                @else
                    <div class="mt-2 rounded-xl border border-slate-200 divide-y divide-slate-100">
                        @foreach ($links[$type] as $link)
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 px-4 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-slate-800 break-words">{{ $link['text'] ?: '(tanpa anchor text)' }}</p>
                                    <p class="text-xs text-slate-500 break-all">{{ $link['url'] ?? $link['href'] }}{{ $link['nofollow'] ? ' · nofollow' : '' }}</p>
                                    @if ($link['issue'])
                                        <p class="text-xs text-amber-700">{{ $link['issue'] }}</p>
                                    @endif
                                    @if (!empty($link['status']['location']))
                                        <p class="text-xs text-blue-700 break-all">→ {{ $link['status']['location'] }}</p>
                                    @endif
                                </div>
                                @if ($link['status'])
                                    <x-badge :color="$linkTone[$link['status']['state']] ?? 'slate'" class="shrink-0">{{ $link['status']['label'] }}</x-badge>
                                @elseif (!$link['url'])
                                    <span class="text-xs text-slate-400 shrink-0">Isi kolom website untuk mengecek</span>
                                @else
                                    <span class="text-xs text-slate-400 shrink-0">Belum dicek</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
        <p class="text-xs text-slate-500">Tidak ada aturan jumlah link yang kaku. Link dipasang bila relevan dan membantu pembaca. "Situs menolak pengecekan" biasanya berarti situs memblokir bot; buka manual untuk memastikan.</p>
    </div>
</details>
