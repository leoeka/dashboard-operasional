@extends('layouts.app')
@section('title', $brand->exists ? 'Edit Profil Brand' : 'Profil Brand Baru')

@php
    $fields = [
        'audience' => ['Target audiens', 'Siapa yang ingin dijangkau: usia, asal, minat, masalah mereka.', 'Contoh: Pemilik usaha kecil di Bali usia 25–45 yang butuh website untuk menarik turis.'],
        'voice' => ['Gaya bahasa / tone', 'Bagaimana brand berbicara.', 'Contoh: Santai tapi profesional, ramah, sering memakai contoh nyata, tanpa bahasa teknis berlebihan.'],
        'services' => ['Produk & layanan', 'Apa yang dijual atau ditawarkan, termasuk keunggulannya.', 'Contoh: Pembuatan website hotel dan tour, SEO lokal, desain landing page.'],
        'content_pillars' => ['Pilar konten', 'Tema besar yang diulang setiap minggu.', 'Contoh: Edukasi website, portofolio klien, tips bisnis online, behind the scenes.'],
        'hook_formulas' => ['Formula hook favorit', 'Pola kalimat pembuka yang terbukti bagus. Satu per baris.', "Contoh:\nKesalahan [X] yang bikin [masalah]\n3 tanda website kamu [masalah]\nSebelum vs sesudah [hasil]"],
        'words_to_use' => ['Kata/frasa yang dianjurkan', 'Kata yang sering dipakai brand.', 'Contoh: website yang menjual, booking langsung, tanpa ribet'],
        'words_to_avoid' => ['Kata/frasa yang dihindari', 'Kata atau klaim yang tidak boleh dipakai.', 'Contoh: termurah, dijamin nomor 1, garansi ranking'],
    ];
@endphp

@section('content')
    <x-page-header :title="$brand->exists ? 'Edit Profil Brand' : 'Profil Brand Baru'">
        <x-slot:subtitle>Profil ini disertakan setiap kali Claude membuat konten, supaya hasilnya konsisten dengan suara brand.</x-slot:subtitle>
    </x-page-header>

    @include('instagram._flash')

    <x-card class="max-w-4xl">
        <form method="POST" action="{{ $brand->exists ? route('instagram.brands.update', $brand) : route('instagram.brands.store') }}" class="space-y-5">
            @csrf
            @if ($brand->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Nama brand <span class="text-red-600">*</span></span>
                    <input type="text" name="name" required maxlength="255" value="{{ old('name', $brand->name) }}"
                        class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm" placeholder="Contoh: Master Web Bali">
                </label>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Username Instagram</span>
                    <input type="text" name="instagram_username" maxlength="100" value="{{ old('instagram_username', $brand->instagram_username) }}"
                        class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm" placeholder="Contoh: masterwebbali">
                </label>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Bahasa konten <span class="text-red-600">*</span></span>
                    <select name="language" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm bg-white">
                        @foreach (\App\Models\InstagramBrand::LANGUAGES as $value => $label)
                            <option value="{{ $value }}" @selected(old('language', $brand->language) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Klien (opsional)</span>
                    <select name="client_id" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm bg-white">
                        <option value="">Brand milik Exito sendiri</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected((string) old('client_id', $brand->client_id) === (string) $client->id)>{{ $client->company_name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @foreach ($fields as $name => [$label, $help, $placeholder])
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700">{{ $label }}</span>
                    <span class="block text-xs text-slate-500 mb-1">{{ $help }}</span>
                    <textarea name="{{ $name }}" rows="{{ $name === 'hook_formulas' ? 4 : 3 }}"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" placeholder="{{ $placeholder }}">{{ old($name, $brand->{$name}) }}</textarea>
                </label>
            @endforeach

            <div class="flex flex-wrap justify-end gap-2 pt-2">
                <a href="{{ $brand->exists ? route('instagram.brands.show', $brand) : route('instagram.index') }}"
                    class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Batal</a>
                <button type="submit" class="inline-flex items-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    <i class='bx bx-save' aria-hidden="true"></i> Simpan Profil
                </button>
            </div>
        </form>
    </x-card>

    @if ($brand->exists)
        {{-- ZONA BERBAHAYA --}}
        <x-card class="mt-6 border-red-200">
            <h2 class="font-semibold text-red-700">Hapus profil brand</h2>
            <p class="text-sm text-slate-600 mt-1 leading-relaxed">
                Menghapus <strong>{{ $brand->name }}</strong> beserta semua draf, file yang diunggah, rencana mingguan, data kompetitor, dan analisa.
                Koneksi Instagram-nya ikut diputus. Postingan yang sudah tayang tetap ada di Instagram. <strong>Tindakan ini tidak bisa dibatalkan.</strong>
            </p>
            <form method="POST" action="{{ route('instagram.brands.destroy', $brand) }}" class="mt-4 flex flex-col sm:flex-row gap-3 sm:items-end"
                x-data="{ typed: '' }">
                @csrf
                @method('DELETE')
                <label class="block flex-1">
                    <span class="block text-xs font-semibold text-slate-600 mb-1">Ketik <span class="font-mono text-red-700">{{ $brand->name }}</span> untuk konfirmasi</span>
                    <input type="text" name="confirm_name" x-model="typed" autocomplete="off" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                    @error('confirm_name') <span class="block text-xs text-red-600 mt-1">{{ $message }}</span> @enderror
                </label>
                <button type="submit" :disabled="typed !== @js($brand->name)"
                    class="inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-xl bg-red-600 text-sm font-semibold text-white hover:bg-red-700 transition disabled:opacity-40 disabled:cursor-not-allowed">
                    <i class='bx bx-trash' aria-hidden="true"></i> Hapus brand
                </button>
            </form>
        </x-card>
    @endif
@endsection
