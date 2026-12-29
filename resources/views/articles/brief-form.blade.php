@extends('layouts.app')
@section('title', 'Buat Brief & Outline')

@php
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
@endphp

@section('content')
    <x-page-header title="Buat brief & outline">
        <x-slot:subtitle>Claude menyusun kerangka artikel dari keyword dan search intent. Hasilnya draf yang wajib ditinjau penulis.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('articles.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Batal</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <form method="POST" action="{{ route('articles.briefs.store') }}" class="max-w-3xl" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <x-card padding="p-6" class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $label }}" for="main_keyword">Keyword utama</label>
                    <input id="main_keyword" type="text" name="main_keyword" value="{{ old('main_keyword') }}" required class="{{ $input }}" placeholder="jasa pembuatan website villa bali">
                </div>
                <div>
                    <label class="{{ $label }}" for="website">Website</label>
                    <input id="website" type="text" name="website" value="{{ old('website') }}" class="{{ $input }}" placeholder="exitobali.com">
                </div>
            </div>
            <div>
                <label class="{{ $label }}" for="secondary">Keyword turunan (opsional)</label>
                <textarea id="secondary" name="secondary" rows="3" class="{{ $input }}" placeholder="satu keyword per baris">{{ old('secondary') }}</textarea>
            </div>
            <div>
                <label class="{{ $label }}" for="audience">Target pembaca</label>
                <textarea id="audience" name="audience" rows="2" required class="{{ $input }}" placeholder="Pemilik villa di Bali yang ingin menerima booking langsung tanpa komisi OTA">{{ old('audience') }}</textarea>
            </div>
            <div>
                <label class="{{ $label }}" for="intent">Search intent (tujuan orang yang mencari)</label>
                <select id="intent" name="intent" class="{{ $input }}">
                    @foreach ($intents as $key => $text)
                        <option value="{{ $key }}" @selected(old('intent', 'informational') === $key)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}" for="notes">Catatan tambahan (opsional)</label>
                <textarea id="notes" name="notes" rows="3" class="{{ $input }}" placeholder="Sudut pandang, layanan yang ingin ditonjolkan, hal yang harus dihindari…">{{ old('notes') }}</textarea>
            </div>
            <button class="min-h-11 rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60" :disabled="busy">
                <span x-show="!busy">Buat brief & outline</span><span x-show="busy" x-cloak>Claude sedang menyusun… (±30 detik)</span>
            </button>
        </x-card>
    </form>
@endsection
