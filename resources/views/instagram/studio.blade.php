@extends('layouts.app')
@section('title', 'Instagram Studio · ' . $brand->name)

@php
    $planStatus = [
        'generating' => ['Sedang dibuat', 'blue'],
        'ready' => ['Siap ditinjau', 'amber'],
        'failed' => ['Gagal', 'red'],
        'approved' => ['Disetujui', 'emerald'],
    ];
@endphp

@section('content')
    <x-page-header :title="$brand->name">
        <x-slot:subtitle>
            {{ $brand->instagram_username ? '@' . ltrim($brand->instagram_username, '@') . ' · ' : '' }}{{ $brand->languageLabel() }}{{ $brand->client ? ' · Klien: ' . $brand->client->company_name : '' }}
        </x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Semua brand</a>
            <a href="{{ route('instagram.brands.edit', $brand) }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                <i class='bx bx-cog' aria-hidden="true"></i> Edit profil brand
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    {{-- KONEKSI INSTAGRAM (tahap 2) --}}
    <x-card class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $brand->isConnected() ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                    <i class='bx bxl-instagram text-xl' aria-hidden="true"></i>
                </span>
                <div>
                    @if ($brand->isConnected())
                        <p class="text-sm font-semibold text-slate-800">Terhubung ke {{ '@' . ($brand->ig_connected_username ?? $brand->ig_user_id) }}</p>
                        <p class="text-xs text-slate-500">Sejak {{ \App\Support\LocalTime::format($brand->ig_connected_at) }}{{ $brand->ig_token_expires_at ? ' · token berlaku sampai ' . \App\Support\LocalTime::format($brand->ig_token_expires_at) : '' }}</p>
                    @else
                        <p class="text-sm font-semibold text-slate-800">Akun Instagram belum terhubung</p>
                        <p class="text-xs text-slate-500">Hubungkan untuk melihat followers dan performa postingan. Login dilakukan di halaman Meta, password tidak disimpan di sistem.</p>
                    @endif
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($brand->isConnected())
                    <a href="{{ route('instagram.insights', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                        <i class='bx bx-bar-chart-alt-2' aria-hidden="true"></i> Lihat statistik
                    </a>
                    <a href="{{ route('instagram.comments', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class='bx bx-message-rounded-dots' aria-hidden="true"></i> Komentar
                    </a>
                    <a href="{{ route('instagram.messages', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class='bx bx-envelope' aria-hidden="true"></i> DM
                    </a>
                    <a href="{{ route('instagram.competitors', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class='bx bx-search-alt' aria-hidden="true"></i> Riset kompetitor
                    </a>
                    <a href="{{ route('instagram.channels', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <i class='bx bx-share-alt' aria-hidden="true"></i> Kanal posting
                    </a>
                    <a href="{{ route('instagram.connect', $brand) }}"
                        class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Hubungkan ulang</a>
                    <form method="POST" action="{{ route('instagram.disconnect', $brand) }}" onsubmit="return confirm('Putuskan koneksi Instagram brand ini?')">
                        @csrf
                        <button type="submit" class="inline-flex items-center min-h-11 px-4 rounded-xl border border-red-200 bg-white text-sm font-semibold text-red-600 hover:bg-red-50 transition">Putuskan</button>
                    </form>
                @else
                    <a href="{{ route('instagram.connect', $brand) }}"
                        class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                        <i class='bx bxl-instagram' aria-hidden="true"></i> Hubungkan Instagram
                    </a>
                @endif
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        {{-- BUAT KONTEN --}}
        <x-card>
            <h2 class="font-semibold text-slate-800">Buat konten</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-4">Claude membuat 3 pilihan hook, script, caption, hashtag, dan arahan visual. Biasanya 10–40 detik.</p>
            <form method="POST" action="{{ route('instagram.drafts.generate', $brand) }}" class="space-y-4" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="block">
                        <span class="block text-sm font-semibold text-slate-700 mb-1">Format</span>
                        <select name="format" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm bg-white">
                            @foreach (\App\Models\InstagramContentDraft::FORMATS as $value => $label)
                                <option value="{{ $value }}" @selected(old('format', 'reel') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="block text-sm font-semibold text-slate-700 mb-1">Tujuan</span>
                        <select name="goal" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm bg-white">
                            <option value="">Biarkan Claude memilih</option>
                            @foreach (\App\Models\InstagramContentDraft::GOALS as $value => $label)
                                <option value="{{ $value }}" @selected(old('goal') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Topik <span class="font-normal text-slate-500">(kosongkan kalau belum ada ide)</span></span>
                    <input type="text" name="topic" maxlength="255" value="{{ old('topic') }}"
                        class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm" placeholder="Contoh: Kenapa website hotel harus bisa booking langsung">
                </label>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Catatan tambahan <span class="font-normal text-slate-500">(opsional)</span></span>
                    <textarea name="notes" rows="2" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Contoh: Ada promo akhir tahun diskon 20% sampai 31 Desember">{{ old('notes') }}</textarea>
                </label>
                <button type="submit" :disabled="busy"
                    class="inline-flex items-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition disabled:opacity-60">
                    <i class='bx bx-bulb' aria-hidden="true" x-show="!busy"></i>
                    <i class='bx bx-loader-alt bx-spin' aria-hidden="true" x-show="busy" x-cloak></i>
                    <span x-text="busy ? 'Claude sedang menulis…' : 'Buat Konten'">Buat Konten</span>
                </button>
            </form>
        </x-card>

        {{-- RENCANA SEMINGGU --}}
        <x-card>
            <h2 class="font-semibold text-slate-800">Rencana seminggu</h2>
            <p class="text-xs text-slate-500 mt-0.5 mb-4">Kalender 7 hari lengkap dengan hook, script, caption, hashtag, dan jam posting. Dibuat di antrean, biasanya 1–3 menit.</p>
            <form method="POST" action="{{ route('instagram.plans.generate', $brand) }}" class="space-y-4">
                @csrf
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Mulai tanggal</span>
                    <input type="date" name="week_start" required value="{{ old('week_start', $nextMonday) }}"
                        class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                </label>
                <label class="block">
                    <span class="block text-sm font-semibold text-slate-700 mb-1">Tujuan minggu ini <span class="font-normal text-slate-500">(opsional)</span></span>
                    <textarea name="goal" rows="2" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Contoh: Promosikan paket website hotel dan dapatkan 5 DM calon klien">{{ old('goal') }}</textarea>
                </label>
                <button type="submit" class="inline-flex items-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    <i class='bx bx-calendar-week' aria-hidden="true"></i> Buat Rencana
                </button>
            </form>

            @if ($plans->isNotEmpty())
                <div class="mt-5 border-t border-slate-100 pt-4 space-y-2">
                    @foreach ($plans as $plan)
                        @php [$statusLabel, $statusColor] = $planStatus[$plan->status] ?? [$plan->status, 'slate']; @endphp
                        <a href="{{ route('instagram.plans.show', [$brand, $plan]) }}"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-4 py-3 hover:bg-slate-50 transition">
                            <span class="text-sm font-semibold text-slate-800">{{ $plan->weekLabel() }}</span>
                            <x-badge :color="$statusColor">{{ $statusLabel }}</x-badge>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    {{-- DRAF KONTEN --}}
    <x-card>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="font-semibold text-slate-800">Draf konten</h2>
            @if ($drafts->isNotEmpty())
                <p class="text-xs text-slate-500">Buka draf untuk mengedit atau menghapusnya.</p>
            @endif
        </div>
        @if ($drafts->isEmpty())
            <x-empty-state icon="bx-edit" title="Belum ada draf" description="Draf yang dibuat Claude akan muncul di sini." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($drafts as $draft)
                    <a href="{{ route('instagram.drafts.show', [$brand, $draft]) }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 py-3 hover:bg-slate-50 rounded-lg px-2 -mx-2 transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800 truncate">{{ $draft->topic ?: \Illuminate\Support\Str::limit($draft->hook, 80) }}</p>
                            <p class="text-xs text-slate-500">{{ $draft->formatLabel() }} &middot; {{ \App\Support\LocalTime::format($draft->created_at) }}</p>
                        </div>
                        @php
                            [$badgeColor, $badgeText] = match (true) {
                                $draft->isPublished() => ['emerald', 'Tayang'],
                                $draft->isScheduled() => ['purple', 'Terjadwal ' . \App\Support\LocalTime::format($draft->scheduled_at, 'd M H.i')],
                                $draft->isPublishing() => ['blue', 'Sedang diposting'],
                                $draft->publish_status === 'failed' => ['red', 'Gagal posting'],
                                $draft->isApproved() => ['emerald', 'Disetujui'],
                                default => ['amber', 'Draf'],
                            };
                        @endphp
                        <x-badge :color="$badgeColor" class="shrink-0 self-start sm:self-auto">{{ $badgeText }}</x-badge>
                    </a>
                @endforeach
            </div>
        @endif
    </x-card>
@endsection
