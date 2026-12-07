@extends('layouts.app')
@section('title', 'Tambah Klien')

@section('content')
    <div class="space-y-6">
        <header>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">Tambah Klien &amp; Draft Proyek</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Isi data klien dan layanan yang diminta. Proyek tersimpan sebagai draft (status Permintaan).</p>
        </header>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 min-w-0">

        @if (session('error'))
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-md">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-50 border-l-4 border-l-red-700 text-red-700 rounded-md">
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('clients.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-sm"
            id="requestForm">
            @csrf

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm">
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900 dark:text-slate-100 mb-5"><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm text-white">1</span>Informasi Klien</h3>
                <div class="mb-4">
                    <label for="clientSelect" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Pilih Klien</label>
                    <select name="client_id" id="clientSelect"
                        class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                        <option value="">-- Klien Baru --</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}"
                                data-contact="{{ $client->contact_name }}"
                                data-company="{{ $client->company_name }}"
                                data-email="{{ $client->email }}"
                                data-phone="{{ $client->phone }}"
                                data-address="{{ $client->address }}"
                                @selected(old('client_id') == $client->id)>
                                {{ $client->company_name }} - {{ $client->contact_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="newClientFields">
                    <div>
                        <label for="client_name" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Nama Kontak <span
                                class="text-red-700">*</span></label>
                        <input type="text" id="client_name" name="client_name" value="{{ old('client_name') }}"
                            placeholder="Contoh: Dimas Pratama" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div>
                        <label for="company_name" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Nama Perusahaan / Bisnis <span
                                class="text-red-700">*</span></label>
                        <input type="text" id="company_name" name="company_name" value="{{ old('company_name') }}"
                            placeholder="Contoh: PT Exito Bali Digital" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            placeholder="nama@perusahaan.co.id" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">No. Telepon / WhatsApp</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                            placeholder="Contoh: 0812 3456 7890" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div class="md:col-span-2">
                        <label for="address" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Alamat</label>
                        <textarea id="address" name="address" rows="2"
                            placeholder="Alamat lengkap klien" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">{{ old('address') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm">
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900 dark:text-slate-100 mb-5"><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm text-white">2</span>Permintaan Proyek</h3>

                <div class="mb-4">
                    <label for="project_name" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Nama Proyek <span
                            class="text-red-700">*</span></label>
                    <input type="text" id="project_name" name="project_name" value="{{ old('project_name') }}"
                        placeholder="Contoh: Website Company Profile Exito" class="mt-1 block w-full min-h-11 border border-slate-300 dark:border-slate-700 rounded-xl px-3 py-2 focus:ring-brand-500 focus:border-brand-500">
                </div>

                <label class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mb-2">Layanan yang Diminta <span
                        class="text-red-700">*</span></label>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label
                        class="service-option flex items-start gap-4 border border-slate-200 dark:border-slate-700 rounded-xl p-4 cursor-pointer hover:bg-brand-50 dark:hover:bg-slate-800 has-[:checked]:bg-brand-50 has-[:checked]:border-brand-600 transition">
                        <input type="checkbox" name="service_type[]" value="website" id="chk-website"
                            class="service-checkbox mt-1 h-5 w-5 text-brand-600 border-slate-400 rounded focus:ring-brand-500"
                            {{ in_array('website', old('service_type', [])) ? 'checked' : '' }}>
                        <span class="flex-1"><i class='bx bx-globe text-2xl text-brand-600' aria-hidden="true"></i><span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">Pembuatan Website</span><span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Bangun website profesional sesuai kebutuhan bisnis.</span></span>
                    </label>

                    <label
                        class="service-option flex items-start gap-4 border border-slate-200 dark:border-slate-700 rounded-xl p-4 cursor-pointer hover:bg-brand-50 dark:hover:bg-slate-800 has-[:checked]:bg-brand-50 has-[:checked]:border-brand-600 transition">
                        <input type="checkbox" name="service_type[]" value="seo" id="chk-seo"
                            class="service-checkbox mt-1 h-5 w-5 text-brand-600 border-slate-400 rounded focus:ring-brand-500"
                            {{ in_array('seo', old('service_type', [])) ? 'checked' : '' }}>
                        <span class="flex-1"><i class='bx bx-search-alt text-2xl text-brand-600' aria-hidden="true"></i><span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">Optimasi SEO</span><span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Tingkatkan visibilitas dan performa pencarian website.</span></span>
                    </label>

                    <label
                        class="service-option flex items-start gap-4 border border-slate-200 dark:border-slate-700 rounded-xl p-4 cursor-pointer hover:bg-brand-50 dark:hover:bg-slate-800 has-[:checked]:bg-brand-50 has-[:checked]:border-brand-600 transition">
                        <input type="checkbox" name="service_type[]" value="backlink" id="chk-backlink"
                            class="service-checkbox mt-1 h-5 w-5 text-brand-600 border-slate-400 rounded focus:ring-brand-500"
                            {{ in_array('backlink', old('service_type', [])) ? 'checked' : '' }}>
                        <span class="flex-1"><i class='bx bx-link text-2xl text-brand-600' aria-hidden="true"></i><span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">Backlink</span><span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">Bangun tautan berkualitas untuk mendukung SEO.</span></span>
                    </label>
                </div>
                <p id="service-error" class="text-xs text-red-700 mt-2 hidden">Pilih setidaknya satu layanan.</p>
                <a href="{{ route('pages.seo-analysis') }}" class="inline-flex min-h-11 items-center gap-2 mt-3 text-sm font-semibold text-brand-600 hover:text-brand-700">
                    <i class='bx bx-search-alt'></i> Analisa SEO / SXO / GEO dari URL website
                </a>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm service-section" id="section-website" style="display:none;">
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900 dark:text-slate-100 mb-5"><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm text-white">3</span>Kebutuhan Proyek Website</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Kategori resmi dari config/website_categories.php; jenis website mengikuti kategori. --}}
                    @php
                        $websiteCategories = config('website_categories', []);
                    @endphp
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4"
                        x-data="{
                            types: @js(collect($websiteCategories)->map(fn ($category) => $category['types'])),
                            category: @js(old('website_category', '')),
                            type: @js(old('website_type', '')),
                        }">
                        <div>
                            <label for="website_category" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Kategori Website <span
                                    class="text-red-700">*</span></label>
                            <select id="website_category" name="website_category" x-model="category" @change="type = ''"
                                class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($websiteCategories as $categoryKey => $category)
                                    <option value="{{ $categoryKey }}" @selected(old('website_category') === $categoryKey)>{{ $category['label'] }}</option>
                                @endforeach
                            </select>
                            @error('website_category')
                                <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="website_type" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Jenis Website <span
                                    class="text-red-700">*</span></label>
                            <select id="website_type" name="website_type" x-model="type" :disabled="!category"
                                class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 disabled:opacity-60 conditional-required">
                                <option value="">-- Pilih Jenis Website --</option>
                                <template x-for="option in (types[category] || [])" :key="option">
                                    <option :value="option" x-text="option" :selected="option === type"></option>
                                </template>
                            </select>
                            <p x-show="!category" class="text-xs text-slate-500 mt-1">Pilih kategori dulu.</p>
                            @error('website_type')
                                <p class="text-xs text-red-700 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label for="user_story" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Tujuan Utama Website <span
                                class="text-red-700">*</span></label>
                        <textarea id="user_story" name="user_story" rows="3"
                            placeholder="Contoh: memperkenalkan bisnis dan mendapatkan calon pelanggan"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">{{ old('user_story') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label for="target_market" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Target Pasar / Audiens</label>
                        <textarea id="target_market" name="target_market" rows="2"
                            placeholder="Contoh: pemilik usaha kecil di Bali"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">{{ old('target_market') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label for="website_features" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Konten &amp; Fitur yang Dibutuhkan <span
                                class="text-red-700">*</span></label>
                        <textarea id="website_features" name="website_features" rows="3"
                            placeholder="Contoh: halaman layanan, galeri, formulir kontak"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">{{ old('website_features') }}</textarea>
                    </div>

                    <div class="md:col-span-2 border-t border-slate-200 pt-4">
                        <h4 class="text-base font-semibold text-slate-900 dark:text-slate-100 mb-2">Referensi Merek &amp; Desain</h4>

                        <label for="client_logo" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Logo Klien</label>
                        <input type="file" id="client_logo" name="client_logo" accept="image/png,image/jpeg,image/webp"
                            class="min-h-11 mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <label for="designReferenceType" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Jenis Referensi Desain</label>
                                <select name="design_reference_type" id="designReferenceType"
                                    class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                                    <option value="none" @selected(old('design_reference_type', 'none') === 'none')>Tanpa referensi</option>
                                    <option value="image" @selected(old('design_reference_type') === 'image')>Unggah gambar</option>
                                    <option value="zip" @selected(old('design_reference_type') === 'zip')>Unggah template ZIP</option>
                                    <option value="url" @selected(old('design_reference_type') === 'url')>URL website</option>
                                </select>
                            </div>
                            <div id="designReferenceFileField">
                                <label for="design_reference_file" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">File Referensi</label>
                                <input type="file" id="design_reference_file" name="design_reference_file" accept="image/png,image/jpeg,image/webp,.zip"
                                    class="min-h-11 mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                            </div>
                            <div id="designReferenceUrlField">
                                <label for="design_reference_url" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">URL Website Referensi</label>
                                <input type="url" id="design_reference_url" name="design_reference_url" value="{{ old('design_reference_url') }}"
                                    placeholder="https://contoh-website.co.id"
                                    class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                            </div>
                        </div>

                        <span class="block text-sm font-semibold text-slate-800 dark:text-slate-200 mt-4">Apakah klien memiliki aset? (logo, foto, dokumen) <span
                                class="text-red-700">*</span></span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                            <label
                                class="flex items-center gap-3 border border-slate-500 rounded-md p-3 cursor-pointer hover:bg-brand-50 has-[:checked]:bg-brand-50 has-[:checked]:border-brand-600">
                                <input type="radio" name="has_client_assets" value="1" id="client_assets_yes"
                                    class="h-5 w-5 text-brand-600 border-slate-500 rounded-full focus:ring-brand-500"
                                    @checked(old('has_client_assets') === '1')>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">Ya</span>
                            </label>

                            <label
                                class="flex items-center gap-3 border border-slate-500 rounded-md p-3 cursor-pointer hover:bg-brand-50 has-[:checked]:bg-brand-50 has-[:checked]:border-brand-600">
                                <input type="radio" name="has_client_assets" value="0" id="client_assets_no"
                                    class="h-5 w-5 text-brand-600 border-slate-500 rounded-full focus:ring-brand-500"
                                    @checked(old('has_client_assets') === '0')>
                                <span class="text-sm font-semibold text-slate-800 dark:text-slate-200">Tidak</span>
                            </label>
                        </div>

                        <div id="clientAssetsUploadField" class="mt-3 {{ old('has_client_assets') === '1' ? '' : 'hidden' }}">
                            <label for="client_asset_files" class="block text-sm font-semibold text-slate-800">
                                Unggah File Aset Klien (Foto, Dokumen, Konten)
                            </label>
                            <input type="file" id="client_asset_files" name="client_asset_files[]" multiple
                                accept="image/png,image/jpeg,image/webp,.pdf,.doc,.docx,.zip,.txt,.svg"
                                class="min-h-11 mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                            <p class="mt-1 text-xs text-slate-500">Bisa memilih beberapa file sekaligus (foto, dokumen brief, profile, dll. Maks. 20MB per file).</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm service-section" id="section-seo" style="display:none;">
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900 dark:text-slate-100 mb-5"><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm text-white">4</span>Kebutuhan SEO</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2" id="seo-existing-url-wrapper">
                        <label for="seo_target_url" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">URL Website yang Dioptimasi <span
                                class="text-red-700">*</span></label>
                        <input type="text" name="seo_target_url" id="seo_target_url"
                            value="{{ old('seo_target_url') }}"
                            placeholder="https://website-klien.co.id"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">

                        <button type="button" id="btnAnalyzePreview" disabled
                            class="min-h-11 mt-2 inline-flex items-center gap-2 text-xs font-semibold px-3 py-2 rounded-md bg-brand-600 text-white hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed">
                            Analisis Sekarang
                        </button>

                        <div id="previewProgress" class="hidden mt-2">
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div id="previewProgressBar" class="bg-brand-600 h-2 rounded-full transition-all" style="width:0%"></div>
                            </div>
                            <p id="previewProgressMessage" class="text-xs text-slate-600 mt-1"></p>
                        </div>

                        <div id="previewError" class="hidden mt-2 text-sm text-red-700 bg-red-50 border-l-4 border-l-red-700 rounded-md p-4"></div>

                        <div id="previewResult" class="hidden mt-3 border-t pt-3 space-y-3"></div>

                        <input type="hidden" name="analysis_token" id="analysisToken" value="">
                    </div>

                    <div>
                        <label for="seo_location" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Target Lokasi / Area (jika ada)</label>
                        <input type="text" id="seo_location" name="seo_location"
                            value="{{ old('seo_location') }}"
                            placeholder="Contoh: Denpasar, Bali"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div>
                        <label for="seo_cms_platform" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Platform Website Klien <span
                                class="text-red-700">*</span></label>
                        <select id="seo_cms_platform" name="seo_cms_platform"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">
                            <option value="">-- Pilih Platform --</option>
                            <option value="wordpress" {{ old('seo_cms_platform') == 'wordpress' ? 'selected' : '' }}>WordPress</option>
                            <option value="baru" {{ old('seo_cms_platform') == 'baru' ? 'selected' : '' }}>Website Baru (dibuat oleh kami)</option>
                            <option value="lainnya" {{ old('seo_cms_platform') == 'lainnya' ? 'selected' : '' }}>Platform Lain (publikasi manual)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm service-section" id="section-backlink" style="display:none;">
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900 dark:text-slate-100 mb-5"><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm text-white">5</span>Kebutuhan Backlink</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2" id="backlink-existing-url-wrapper">
                        <label for="backlink_target_url" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">URL Tujuan Backlink <span
                                class="text-red-700">*</span></label>
                        <input type="text" name="backlink_target_url" id="backlink_target_url"
                            value="{{ old('backlink_target_url') }}"
                            placeholder="https://halaman-tujuan.co.id"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">
                    </div>

                    <div>
                        <label for="backlink_quantity" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Jumlah Backlink <span
                                class="text-red-700">*</span></label>
                        <input type="number" id="backlink_quantity" min="1" name="backlink_quantity"
                            value="{{ old('backlink_quantity') }}"
                            placeholder="Contoh: 10"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500 conditional-required">
                    </div>

                    <div>
                        <label for="backlink_anchor_text" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Teks Anchor</label>
                        <input type="text" id="backlink_anchor_text" name="backlink_anchor_text" value="{{ old('backlink_anchor_text') }}"
                            placeholder="Contoh: jasa pembuatan website"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div class="md:col-span-2">
                        <label for="backlink_niche" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Niche / Kategori Backlink yang Diinginkan</label>
                        <input type="text" id="backlink_niche" name="backlink_niche"
                            value="{{ old('backlink_niche') }}"
                            placeholder="Contoh: teknologi, pariwisata, atau bisnis"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                    </div>

                    <div>
                        <label for="backlink_anchor_type" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Jenis Teks Anchor yang Diinginkan</label>
                        <select id="backlink_anchor_type" name="backlink_anchor_type[]" multiple
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                            @php $anchorTypes = (array) old('backlink_anchor_type', []); @endphp
                            <option value="exact_match" @selected(in_array('exact_match', $anchorTypes))>Pencocokan Tepat (kata kunci persis)</option>
                            <option value="partial_match" @selected(in_array('partial_match', $anchorTypes))>Pencocokan Sebagian</option>
                            <option value="branding" @selected(in_array('branding', $anchorTypes))>Branding (nama merek)</option>
                            <option value="generic" @selected(in_array('generic', $anchorTypes))>Umum (klik di sini, dll.)</option>
                        </select>
                    </div>

                    <div>
                        <label for="backlink_priority" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Prioritas</label>
                        <select id="backlink_priority" name="backlink_priority"
                            class="mt-1 block w-full min-h-11 border border-slate-500 rounded-md p-2 focus:ring-brand-500 focus:border-brand-500">
                            <option value="quality" @selected(old('backlink_priority', 'quality') === 'quality')>Kualitas (lebih sedikit, situs berotoritas tinggi)</option>
                            <option value="quantity" @selected(old('backlink_priority') === 'quantity')>Kuantitas (lebih banyak situs, otoritas bervariasi)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-end gap-3 pt-4">
                <a href="{{ route('pages.projects') }}"
                    class="min-h-11 px-5 py-2.5 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 text-center">Batal</a>
                <button type="submit"
                    class="min-h-11 px-5 py-2.5 bg-brand-600 text-white rounded-xl hover:bg-brand-700 font-semibold">
                    Simpan Draft
                </button>
            </div>
        </form>
            </div>

            <aside class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 sm:p-6 shadow-sm lg:sticky lg:top-24">
                <div class="flex items-center gap-3 mb-4">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-900/40 text-brand-600"><i class='bx bx-list-check text-2xl' aria-hidden="true"></i></span>
                    <div>
                        <h2 class="font-bold text-slate-900 dark:text-slate-100">Langkah berikutnya</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Draft proyek Anda</p>
                    </div>
                </div>
                <ol class="space-y-4 text-sm text-slate-600 dark:text-slate-300">
                    <li class="flex gap-3"><span class="font-semibold text-brand-600">01</span><span>Isi informasi kontak dan bisnis klien.</span></li>
                    <li class="flex gap-3"><span class="font-semibold text-brand-600">02</span><span>Pilih satu atau beberapa layanan yang dibutuhkan.</span></li>
                    <li class="flex gap-3"><span class="font-semibold text-brand-600">03</span><span>Lengkapi detail tambahan sesuai layanan, lalu simpan sebagai draft.</span></li>
                </ol>
                <div class="mt-5 rounded-xl bg-brand-50 dark:bg-slate-800 p-4 text-xs leading-relaxed text-brand-700 dark:text-slate-300">
                    Status awal proyek adalah <strong>Permintaan</strong>. Detail dapat dilanjutkan setelah draft tersimpan.
                </div>
            </aside>
        </div>
    </div>

    <style>
        #requestForm input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        #requestForm select,
        #requestForm textarea {
            min-height: 2.75rem;
            border-radius: 0.75rem;
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
    </style>

    <script>
        (function() {
            const checkboxes = {
                website: document.getElementById('chk-website'),
                seo: document.getElementById('chk-seo'),
                backlink: document.getElementById('chk-backlink'),
            };

            const sections = {
                website: document.getElementById('section-website'),
                seo: document.getElementById('section-seo'),
                backlink: document.getElementById('section-backlink'),
            };

            const serviceError = document.getElementById('service-error');
            const seoUrlInput = document.getElementById('seo_target_url');
            const backlinkUrlInput = document.getElementById('backlink_target_url');
            const clientSelect = document.getElementById('clientSelect');
            const newClientFields = document.getElementById('newClientFields');

            function toggleClientMode() {
                const selected = clientSelect?.selectedOptions[0];
                const isExistingClient = Boolean(clientSelect?.value);

                newClientFields?.querySelectorAll('input, textarea').forEach(field => {
                    field.disabled = isExistingClient;
                });

                ['client_name', 'company_name'].forEach(name => {
                    const field = document.querySelector(`#newClientFields [name="${name}"]`);
                    if (field) field.required = !isExistingClient;
                });

                if (isExistingClient && selected) {
                    const values = {
                        client_name: selected.dataset.contact || '',
                        company_name: selected.dataset.company || '',
                        email: selected.dataset.email || '',
                        phone: selected.dataset.phone || '',
                        address: selected.dataset.address || '',
                    };

                    Object.entries(values).forEach(([name, value]) => {
                        const field = document.querySelector(`[name="${name}"]`);
                        if (field) {
                            field.value = value;
                            field.dataset.autofilled = '1';
                        }
                    });
                } else {
                    newClientFields?.querySelectorAll('input, textarea').forEach(field => {
                        if (field.dataset.autofilled === '1') {
                            field.value = '';
                            delete field.dataset.autofilled;
                        }
                    });
                }
            }

            clientSelect?.addEventListener('change', toggleClientMode);
            toggleClientMode();

            function setConditionalRequired(section, isActive) {
                section.querySelectorAll('.conditional-required').forEach(field => {
                    field.required = isActive;
                });
            }

            function toggleSections() {
                Object.keys(checkboxes).forEach(key => {
                    const isChecked = checkboxes[key].checked;
                    sections[key].style.display = isChecked ? 'block' : 'none';
                    setConditionalRequired(sections[key], isChecked);
                });

                const websiteChecked = checkboxes.website.checked;
                const seoChecked = checkboxes.seo.checked;

                if (websiteChecked && seoChecked) {
                    seoUrlInput.required = false;
                } else if (seoChecked) {
                    seoUrlInput.required = true;
                }

                if (!seoChecked) {
                    analysisTokenInput.value = '';
                    previewResult.classList.add('hidden');
                    previewResult.innerHTML = '';
                    previewError.classList.add('hidden');
                }
            }

            function autoFillBacklinkUrl() {
                if (checkboxes.backlink.checked && backlinkUrlInput && !backlinkUrlInput.value && seoUrlInput && seoUrlInput.value) {
                    backlinkUrlInput.value = seoUrlInput.value;
                }
            }

            const analyzeBtn = document.getElementById('btnAnalyzePreview');
            const previewProgress = document.getElementById('previewProgress');
            const previewProgressBar = document.getElementById('previewProgressBar');
            const previewProgressMessage = document.getElementById('previewProgressMessage');
            const previewError = document.getElementById('previewError');
            const previewResult = document.getElementById('previewResult');
            const analysisTokenInput = document.getElementById('analysisToken');
            const PREVIEW_ANALYZE_URL = "{{ route('pages.seo-backlink.preview.analyze') }}";
            const PREVIEW_STATUS_URL = "{{ route('pages.seo-backlink.preview.status') }}";
            let previewPollTimer = null;

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str ?? '';
                return div.innerHTML;
            }

            function updateAnalyzeButtonState() {
                if (analyzeBtn) analyzeBtn.disabled = !seoUrlInput || !seoUrlInput.value.trim();
            }

            seoUrlInput?.addEventListener('input', function () {
                updateAnalyzeButtonState();
                if (analysisTokenInput && analysisTokenInput.value) {
                    analysisTokenInput.value = '';
                    previewResult.classList.add('hidden');
                    previewResult.innerHTML = '';
                }
            });
            updateAnalyzeButtonState();

            analyzeBtn?.addEventListener('click', function () {
                previewError.classList.add('hidden');
                previewResult.classList.add('hidden');
                previewResult.innerHTML = '';
                analysisTokenInput.value = '';

                fetch(PREVIEW_ANALYZE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        url: seoUrlInput.value.trim(),
                        location: document.querySelector('[name="seo_location"]')?.value || '',
                        business_name: document.querySelector('[name="company_name"]')?.value || '',
                        business_type: document.querySelector('[name="website_type"]')?.value || '',
                    }),
                })
                    .then(res => res.json())
                    .then(data => {
                        if (!data.token) throw new Error('no token');
                        analysisTokenInput.value = data.token;
                        previewProgress.classList.remove('hidden');
                        clearInterval(previewPollTimer);
                        previewPollTimer = setInterval(() => checkPreviewStatus(data.token), 2500);
                        checkPreviewStatus(data.token);
                    })
                    .catch(() => {
                        previewError.textContent = 'Failed to start analysis. Please try again.';
                        previewError.classList.remove('hidden');
                    });
            });

            function checkPreviewStatus(token) {
                fetch(`${PREVIEW_STATUS_URL}?token=${encodeURIComponent(token)}`, { headers: { Accept: 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'queued' || data.status === 'running') {
                            previewProgressBar.style.width = (data.progress || 0) + '%';
                            previewProgressMessage.textContent = data.message || '';
                        } else if (data.status === 'done') {
                            clearInterval(previewPollTimer);
                            previewProgress.classList.add('hidden');
                            renderPreviewResult(data);
                        } else if (data.status === 'failed') {
                            clearInterval(previewPollTimer);
                            previewProgress.classList.add('hidden');
                            previewError.textContent = data.message || 'Analysis failed.';
                            previewError.classList.remove('hidden');
                            analysisTokenInput.value = '';
                        }
                    })
                    .catch(() => {});
            }

            function renderPreviewResult(data) {
                const rec = data.recommendations || {};
                const topics = data.topics || {};
                const competitors = data.competitor_urls || [];
                let html = '';

                if (topics.core_topics && topics.core_topics.length) {
                    html += '<div><p class="text-xs text-slate-600 mb-1">Detected topics</p><div>' +
                        topics.core_topics.map(t => `<span class="inline-block bg-slate-100 text-slate-600 text-xs px-2 py-1 rounded-full mr-1 mb-1">${escapeHtml(t)}</span>`).join('') +
                        '</div></div>';
                }

                if (rec.main_keywords && rec.main_keywords.length) {
                    html += '<div><p class="text-xs text-slate-600 mb-2">Keyword candidates (' + rec.main_keywords.length + ')</p><div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr class="text-left text-xs text-slate-500 border-b"><th class="pb-1 pr-3">Keyword</th><th class="pb-1 pr-3">Search volume/month</th><th class="pb-1">Ads competition</th></tr></thead><tbody>';
                    rec.main_keywords.forEach(kw => {
                        html += `<tr class="border-b border-slate-200"><td class="py-1 pr-3 font-semibold text-slate-800">${escapeHtml(kw.keyword)}</td><td class="py-1 pr-3 text-slate-600">${escapeHtml(kw.avg_monthly_searches ?? '—')}</td><td class="py-1 text-slate-600">${escapeHtml(kw.competition ?? '—')}</td></tr>`;
                    });
                    html += '</tbody></table></div></div>';
                }

                if (competitors.length) {
                    html += '<div><p class="text-xs text-slate-600 mb-1">Competitors found</p><ul class="text-sm text-brand-600 space-y-1">' +
                        competitors.map(u => `<li><a href="${encodeURI(u)}" target="_blank" rel="noopener" class="hover:underline break-all">${escapeHtml(u)}</a></li>`).join('') +
                        '</ul></div>';
                }

                if (rec.summary) {
                    html += `<div><p class="text-xs text-slate-600 mb-1">Summary</p><p class="text-sm text-slate-600">${escapeHtml(rec.summary)}</p></div>`;
                }

                html += '<p class="text-xs text-emerald-700">&#10003; This result will be automatically saved once you click Save Draft below.</p>';

                previewResult.innerHTML = html;
                previewResult.classList.remove('hidden');
            }

            Object.values(checkboxes).forEach(chk => {
                chk.addEventListener('change', toggleSections);
            });

            checkboxes.backlink.addEventListener('change', autoFillBacklinkUrl);
            seoUrlInput?.addEventListener('blur', autoFillBacklinkUrl);

            document.getElementById('requestForm').addEventListener('submit', function(e) {
                const anyChecked = Object.values(checkboxes).some(chk => chk.checked);
                if (!anyChecked) {
                    e.preventDefault();
                    serviceError.classList.remove('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    serviceError.classList.add('hidden');
                }
            });

            toggleSections();

            const designReferenceType = document.getElementById('designReferenceType');
            const designReferenceFileField = document.getElementById('designReferenceFileField');
            const designReferenceUrlField = document.getElementById('designReferenceUrlField');

            function toggleDesignReferenceFields() {
                const type = designReferenceType?.value || 'none';
                const showFile = ['image', 'zip'].includes(type);
                const showUrl = type === 'url';
                designReferenceFileField.style.display = showFile ? 'block' : 'none';
                designReferenceUrlField.style.display = showUrl ? 'block' : 'none';
                const fileInput = document.getElementById('design_reference_file');
                const urlInput = document.getElementById('design_reference_url');
                if (fileInput) fileInput.disabled = !showFile;
                if (urlInput) urlInput.disabled = !showUrl;
            }

            designReferenceType?.addEventListener('change', toggleDesignReferenceFields);
            toggleDesignReferenceFields();

            const clientAssetsYes = document.getElementById('client_assets_yes');
            const clientAssetsNo = document.getElementById('client_assets_no');
            const clientAssetsUploadField = document.getElementById('clientAssetsUploadField');

            function toggleClientAssetsUpload() {
                if (clientAssetsUploadField) {
                    clientAssetsUploadField.classList.toggle('hidden', !clientAssetsYes?.checked);
                }
            }

            clientAssetsYes?.addEventListener('change', toggleClientAssetsUpload);
            clientAssetsNo?.addEventListener('change', toggleClientAssetsUpload);
            toggleClientAssetsUpload();
        })();
    </script>
@endsection