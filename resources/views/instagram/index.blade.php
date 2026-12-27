@extends('layouts.app')
@section('title', 'Instagram Studio')

@section('content')
    <x-page-header title="Instagram Studio">
        <x-slot:subtitle>Buat ide, script, caption, dan rencana konten mingguan dengan Claude. Semua hasil berupa draf yang disetujui tim.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.create') }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-plus text-lg' aria-hidden="true"></i> Brand Baru
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($brands->isEmpty())
        <x-card>
            <x-empty-state icon="bxl-instagram" title="Belum ada profil brand"
                description="Mulai dengan membuat profil brand: target audiens, gaya bahasa, layanan, dan formula hook. Profil ini dipakai Claude setiap kali membuat konten.">
                <a href="{{ route('instagram.brands.create') }}"
                    class="mt-4 inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    <i class='bx bx-plus text-lg' aria-hidden="true"></i> Buat Profil Brand
                </a>
            </x-empty-state>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
            @foreach ($brands as $brand)
                <x-card class="p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">{{ $brand->name }}</p>
                            @if ($brand->instagram_username)
                                <p class="text-sm text-slate-500 truncate">{{ '@' . ltrim($brand->instagram_username, '@') }}</p>
                            @endif
                        </div>
                        <x-badge color="pink">{{ $brand->languageLabel() }}</x-badge>
                    </div>
                    @if ($brand->client)
                        <p class="mt-2 text-xs text-slate-500"><i class='bx bx-buildings mr-1' aria-hidden="true"></i>Klien: {{ $brand->client->company_name }}</p>
                    @endif
                    <p class="mt-3 text-xs text-slate-500">{{ $brand->drafts_count }} draf konten &middot; {{ $brand->weekly_plans_count }} rencana mingguan</p>
                    <a href="{{ route('instagram.brands.show', $brand) }}"
                        class="mt-4 min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700 transition">
                        <i class='bx bx-edit-alt' aria-hidden="true"></i> Buka Studio
                    </a>
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
