@extends('layouts.app')
@section('title', 'Project SEO Exito')

@section('content')
    <x-card class="mb-5 p-5 sm:p-6">
        <div class="flex flex-col 2xl:flex-row 2xl:items-center 2xl:justify-between gap-5">
            <div class="flex items-start gap-4 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-600 flex items-center justify-center shrink-0">
                    <i class='bx bx-check-shield text-2xl' aria-hidden="true"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-slate-900 tracking-tight">Analisa SEO Klien</h1>
                        <span class="px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 text-xs font-semibold">Klien Internal</span>
                    </div>
                    <p class="text-sm text-slate-500 mt-1">Audit mendalam Technical SEO, On-Page, GEO/AEO, dan kata kunci khusus domain milik klien.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 w-full 2xl:w-auto 2xl:min-w-[550px]">
                <select aria-label="Pilih proyek SEO" onchange="if (this.value) window.location.href = this.value"
                    class="min-h-11 min-w-0 flex-1 border border-slate-200 bg-slate-50 rounded-xl px-3 text-sm text-slate-700">
                    <option value="">Pilih proyek SEO yang sudah ada</option>
                    @foreach ($seoProjects as $seoProject)
                        <option value="{{ route('pages.project-workspace', ['project' => $seoProject->id]) }}">{{ $seoProject->client?->company_name ?? $seoProject->client_name }} ({{ $seoProject->seo_requirements['target_url'] ?? $seoProject->client?->website ?? 'URL belum tersedia' }})</option>
                    @endforeach
                </select>
                <a href="{{ $seoProjects->isNotEmpty() ? route('pages.project-workspace', ['project' => $seoProjects->first()->id]) : route('pages.projects') }}" class="min-h-11 shrink-0 inline-flex items-center justify-center gap-2 px-4 rounded-xl bg-purple-600 text-white text-sm font-semibold hover:bg-purple-700 transition whitespace-nowrap">
                    <i class='bx bx-layer'></i> Buka Workspace
                </a>
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
        <x-card class="xl:col-span-2" id="generate-audit">
            <div class="mb-6">
                <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center mb-4">
                    <i class='bx bx-search-alt text-2xl'></i>
                </div>
                <h2 class="text-lg font-bold text-slate-800">Generate Audit Baru</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Masukkan URL website publik. Sistem akan membuat atau mencocokkan project berdasarkan domain,
                    menjalankan pemeriksaan SEO teknis/on-page, SXO berbasis performa, GEO, dan kesiapan Answer Engine (AEO), lalu menyimpan hasilnya di Workspace.
                    Kalau URL sudah pernah dianalisa, hasil sebelumnya otomatis disimpan di <strong>Riwayat Analisa</strong> dan Workspace hanya menampilkan hasil baru.
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-md border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('pages.seo-analysis.analyze') }}" class="space-y-4"
                x-data="{ type: @js(old('analysis_type', $analysisType ?? 'client')) }">
                @csrf

                {{-- Pemisah analisa klien dan riset kompetitor. Riset kompetitor tidak
                     membuat data klien dan tidak masuk daftar/laporan klien. --}}
                <fieldset>
                    <legend class="block text-sm font-semibold text-slate-800 mb-2">Jenis Analisa</legend>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition"
                            :class="type === 'client' ? 'border-brand-600 bg-brand-50' : 'border-slate-300 hover:border-slate-400'">
                            <input type="radio" name="analysis_type" value="client" x-model="type" class="mt-1 h-4 w-4 text-brand-600">
                            <span>
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-900"><i class='bx bx-check-shield text-brand-600' aria-hidden="true"></i> Klien Exito</span>
                                <span class="block text-xs text-slate-500 mt-1">Website milik klien. Dicatat di Clients &amp; CRM dan masuk laporan klien.</span>
                            </span>
                        </label>
                        <label class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition"
                            :class="type === 'competitor' ? 'border-amber-500 bg-amber-50' : 'border-slate-300 hover:border-slate-400'">
                            <input type="radio" name="analysis_type" value="competitor" x-model="type" class="mt-1 h-4 w-4 text-amber-600">
                            <span>
                                <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-900"><i class='bx bx-target-lock text-amber-600' aria-hidden="true"></i> Kompetitor (riset)</span>
                                <span class="block text-xs text-slate-500 mt-1">Website pesaing klien. Disimpan terpisah dan tidak masuk daftar maupun laporan klien.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div x-show="type === 'competitor'" x-cloak>
                    <label for="competitor-for-client" class="block text-sm font-semibold text-slate-800">Kompetitor dari klien</label>
                    <select id="competitor-for-client" name="competitor_for_client_id"
                        :required="type === 'competitor'" :disabled="type !== 'competitor'"
                        class="mt-1 block min-h-12 w-full rounded-md border border-slate-400 px-3 py-2 text-sm text-slate-800 focus:border-brand-600 focus:ring-brand-500">
                        <option value="">-- Pilih klien Exito --</option>
                        @foreach ($clients ?? [] as $exitoClient)
                            <option value="{{ $exitoClient->id }}" @selected((int) old('competitor_for_client_id', $competitorForClientId ?? 0) === $exitoClient->id)>{{ $exitoClient->company_name }}</option>
                        @endforeach
                    </select>
                    @if (($clients ?? collect())->isEmpty())
                        <p class="mt-1 text-xs text-amber-700">Belum ada klien. Tambahkan klien atau jalankan analisa klien terlebih dahulu.</p>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Hasil riset dikelompokkan di menu Analisa Kompetitor per klien ini.</p>
                    @endif
                </div>

                <div>
                    <label for="website-url" class="block text-sm font-semibold text-slate-800">
                        <span x-show="type !== 'competitor'">URL website client</span>
                        <span x-show="type === 'competitor'" x-cloak>URL website kompetitor</span>
                    </label>
                    <input id="website-url" type="text" name="url" value="{{ old('url') }}"
                        placeholder="https://contohwebsite.com" required autocomplete="url"
                        class="mt-1 block min-h-12 w-full rounded-md border border-slate-400 px-3 py-2 text-sm text-slate-800 focus:border-brand-600 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-500">Boleh masukkan domain saja; sistem akan menambahkan https://.</p>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a href="{{ route('pages.projects') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">
                        Kembali ke Project
                    </a>
                    <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                        <i class='bx bx-analyse'></i> Generate Audit Baru <span class="sr-only">Mulai Analisa</span>
                    </button>
                </div>
            </form>
        </x-card>

        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-relaxed text-amber-800 h-fit">
            <h2 class="font-semibold mb-2">Catatan audit</h2>
            Pemeriksaan berbasis URL mencakup data yang dapat dibaca publik. Data Search Console dan GA4 memerlukan akses akun
            Google client, sehingga tidak otomatis tersedia hanya dari URL. Riset backlink / keyword kompetitif tetap tersedia
            melalui layanan SEO &amp; Backlink pada project yang sudah dipilih.
        </div>
    </div>
@endsection
