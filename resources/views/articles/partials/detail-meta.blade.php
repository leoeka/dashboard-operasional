<details class="group bg-white border border-slate-200 rounded-2xl">
    <summary class="flex items-center justify-between cursor-pointer list-none px-5 py-4">
        <span class="font-semibold text-slate-900">Metadata & pratinjau Google</span>
        <i class='bx bx-chevron-down text-xl text-slate-400 group-open:rotate-180 transition' aria-hidden="true"></i>
    </summary>
    <div class="px-5 pb-5 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500 mb-2">Perkiraan tampilan di hasil pencarian</p>
            <p class="text-xs text-slate-600 truncate">{{ $article->website ?: 'website.com' }}{{ $meta['slug'] ? ' › ' . $meta['slug'] : '' }}</p>
            <p class="text-lg text-blue-700 leading-snug">{{ $meta['title'] !== '' ? \Illuminate\Support\Str::limit($meta['title'], $meta['title_range']['max'] + 3) : $article->title }}</p>
            <p class="text-sm text-slate-600 mt-1">{{ $meta['description'] !== '' ? \Illuminate\Support\Str::limit($meta['description'], $meta['description_range']['max'] + 3) : 'Meta description kosong; Google akan mengambil potongan isi artikel.' }}</p>
        </div>
        <div class="space-y-3 text-sm">
            <div class="flex justify-between gap-3"><span class="text-slate-500">Meta title</span><span class="text-slate-800">{{ $meta['title_length'] }} karakter <span class="text-slate-400">(panduan {{ $meta['title_range']['min'] }}–{{ $meta['title_range']['max'] }})</span></span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Meta description</span><span class="text-slate-800">{{ $meta['description_length'] }} karakter <span class="text-slate-400">(panduan {{ $meta['description_range']['min'] }}–{{ $meta['description_range']['max'] }})</span></span></div>
            <div class="flex justify-between gap-3"><span class="text-slate-500">Slug</span><span class="text-slate-800 break-all text-right">{{ $meta['slug'] ?: '–' }}</span></div>
            @if ($meta['duplicates'])
                <div class="rounded-xl bg-amber-50 px-4 py-3 text-amber-800">
                    <p class="font-semibold">Sama dengan artikel lain:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($meta['duplicates'] as $dup)
                            <li>{{ $dup['field'] }} — <a href="{{ route('articles.show', $dup['id']) }}" class="underline">{{ $dup['title'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <p class="text-xs text-slate-500">Batas panjang adalah panduan tampilan, bukan jaminan Google menampilkannya persis seperti ini.</p>
        </div>
    </div>
</details>
