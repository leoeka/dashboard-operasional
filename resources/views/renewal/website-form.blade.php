@extends('layouts.app')
@section('title', $website->exists ? 'Edit Website' : 'Tambah Website')

@php
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
@endphp

@section('content')
    <x-page-header :title="$website->exists ? 'Edit ' . $website->domain : 'Tambah website klien'">
        <x-slot:actions>
            <a href="{{ $website->exists ? route('renewal.websites.show', $website) : route('renewal.websites.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Batal</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <form method="POST" action="{{ $website->exists ? route('renewal.websites.update', $website) : route('renewal.websites.store') }}" class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start"
        x-data="{ clientId: @js((string) old('client_id', $website->client_id)), projects: @js($projects->map->only(['id', 'name', 'client_id'])->values()) }">
        @csrf
        @if ($website->exists) @method('PUT') @endif
        <x-card padding="p-6" class="space-y-5 xl:col-span-2">
            <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-5">
                <div>
                    <label class="{{ $label }}" for="client_id">Klien</label>
                    <select id="client_id" name="client_id" x-model="clientId" required class="{{ $input }}">
                        <option value="">-- Pilih klien --</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}">{{ $client->company_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="project_id">Project (opsional)</label>
                    <select id="project_id" name="project_id" class="{{ $input }}">
                        <option value="">-- Tidak terkait project --</option>
                        <template x-for="project in projects.filter(p => String(p.client_id) === clientId)" :key="project.id">
                            <option :value="project.id" x-text="project.name" :selected="String(project.id) === @js((string) old('project_id', $website->project_id))"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}" for="url">Alamat website</label>
                    <input id="url" type="text" name="url" value="{{ old('url', $website->url) }}" required placeholder="https://villaku.com" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="name">Nama (opsional)</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $website->name) }}" placeholder="Website utama" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="contact_name">Kontak teknis / PIC klien</label>
                    <input id="contact_name" type="text" name="contact_name" value="{{ old('contact_name', $website->contact_name) }}" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="contact_email">Email kontak</label>
                    <input id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', $website->contact_email) }}" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="contact_phone">Telepon / WA kontak</label>
                    <input id="contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone', $website->contact_phone) }}" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $label }}" for="status">Status</label>
                    <select id="status" name="status" class="{{ $input }}">
                        <option value="active" @selected(old('status', $website->status) === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status', $website->status) === 'inactive')>Tidak aktif</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="{{ $label }}" for="notes">Catatan</label>
                <textarea id="notes" name="notes" rows="4" class="{{ $input }}" placeholder="Akses panel ada di password manager, CMS WordPress, dll. Jangan tulis password di sini.">{{ old('notes', $website->notes) }}</textarea>
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="monitor_uptime" value="1" class="mt-0.5 rounded border-slate-300" @checked(old('monitor_uptime', $website->monitor_uptime ?? true))>
                Pantau uptime & SSL website ini
            </label>
            <button class="min-h-11 rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
        </x-card>
        <x-card padding="p-5" class="space-y-3 text-sm text-slate-600">
            <p class="font-semibold text-slate-900">Setelah website disimpan</p>
            <ol class="list-decimal list-inside space-y-1.5">
                <li>Di halaman website, tambahkan <b>jadwal maintenance</b> berkala (backup, update plugin, cek keamanan) beserta PIC-nya.</li>
                <li>Domain, hosting, dan SSL dicatat sebagai <b>langganan di menu Finance</b>, masing-masing dengan tanggal jatuh tempo dan biaya sendiri.</li>
                <li>Bila "Pantau uptime &amp; SSL" dicentang, website dicek otomatis setiap {{ config('renewal.uptime.interval_minutes') }} menit dan tim diberi tahu bila down.</li>
            </ol>
            <p class="text-xs text-slate-500">Jangan menyimpan password panel atau CMS di tools ini.</p>
        </x-card>
    </form>
@endsection
