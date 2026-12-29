<details class="group bg-white border border-slate-200 rounded-2xl" open>
    <summary class="flex items-center justify-between cursor-pointer list-none px-5 py-4">
        <span class="font-semibold text-slate-900">Struktur heading
            <span class="ml-2 text-sm font-normal text-slate-500">H1: {{ $headings['counts']['h1'] }} · H2: {{ $headings['counts']['h2'] }} · H3: {{ $headings['counts']['h3'] }}</span>
        </span>
        <i class='bx bx-chevron-down text-xl text-slate-400 group-open:rotate-180 transition' aria-hidden="true"></i>
    </summary>
    <div class="px-5 pb-5">
        @if ($headings['items'] === [])
            <p class="text-sm text-slate-500">Belum ada heading.</p>
        @else
            <ul class="space-y-1.5">
                @foreach ($headings['items'] as $heading)
                    <li class="flex items-start gap-2" style="padding-left: {{ max(0, $heading['level'] - 1) * 1.25 }}rem">
                        <span class="shrink-0 mt-0.5 rounded-md px-1.5 py-0.5 text-[11px] font-bold {{ $heading['level'] === 1 ? 'bg-brand-100 text-brand-700' : 'bg-slate-100 text-slate-600' }}">H{{ $heading['level'] }}</span>
                        <div class="min-w-0">
                            <span class="text-sm {{ $heading['level'] <= 2 ? 'font-semibold text-slate-800' : 'text-slate-700' }}">{{ $heading['text'] ?: '(kosong)' }}</span>
                            @if ($heading['from_title'])
                                <span class="ml-1 text-xs text-slate-400">dari judul artikel</span>
                            @endif
                            @if ($heading['issue'])
                                <span class="block text-xs text-amber-700">{{ $heading['issue'] }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <p class="mt-4 text-xs text-slate-500">Heading tidak harus memuat keyword. Yang penting jenjangnya rapi (H2 → H3) dan isinya menjelaskan bagian di bawahnya.</p>
    </div>
</details>
