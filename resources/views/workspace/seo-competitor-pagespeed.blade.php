<x-card class="mb-6">
    <h2 class="font-semibold text-slate-800 mb-1">PageSpeed Kompetitor</h2>
    <p class="text-xs text-slate-600 mb-4">Performa, aksesibilitas, praktik terbaik, dan SEO dari kompetitor yang dipilih pada tab Peringkat Kata Kunci.</p>

    @if (!empty($competitorPagespeed))
        <div class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3 gap-4">
            @foreach ($competitorPagespeed as $comp)
                @php $compHost = parse_url($comp['url'], PHP_URL_HOST); @endphp
                <div class="rounded-xl border border-slate-200 p-4 text-center">
                    <p class="text-sm font-semibold text-slate-700 mb-3 break-words" title="{{ $comp['url'] }}">{{ $compHost }}</p>
                    <div class="flex justify-center gap-1">
                        @include('pdf.partials.gauge', ['score' => $comp['scores']['performance'] ?? null, 'label' => 'Performance'])
                        @include('pdf.partials.gauge', ['score' => $comp['scores']['accessibility'] ?? null, 'label' => 'Accessibility'])
                        @include('pdf.partials.gauge', ['score' => $comp['scores']['best_practices'] ?? null, 'label' => 'Best Practices'])
                        @include('pdf.partials.gauge', ['score' => $comp['scores']['seo'] ?? null, 'label' => 'SEO'])
                    </div>
                    @if (!empty($comp['error']))
                        <p class="mt-2 text-xs text-red-700">{{ $comp['error'] }}</p>
                    @endif
                    <div class="mt-3 border-t border-slate-100 pt-2">
                        <a href="https://pagespeed.web.dev/report?url={{ urlencode($comp['url']) }}" target="_blank" rel="noopener"
                            class="inline-flex min-h-11 items-center text-xs text-brand-600 hover:underline">Buka laporan PageSpeed &rarr;</a>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-dashed border-slate-200 p-6 text-sm text-slate-500">
            Belum ada hasil PageSpeed kompetitor. Pilih kompetitor dan jalankan analisis pada tab Peringkat Kata Kunci.
        </div>
    @endif
</x-card>
