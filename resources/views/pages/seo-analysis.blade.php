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
                </p>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-md border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('url') }}
                </div>
            @endif

            <form method="POST" action="{{ route('pages.seo-analysis.analyze') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="website-url" class="block text-sm font-semibold text-slate-800">URL website client</label>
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
