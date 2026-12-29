@extends('layouts.app')
@section('title', 'Kanal Posting · ' . $brand->name)

@php
    $cards = [
        'facebook' => ['bxl-facebook-circle', 'text-blue-600', 'Foto, beberapa foto, atau video ke Facebook Page.', 'Memakai koneksi Meta yang sama dengan Instagram.'],
        'threads' => ['bx-at', 'text-slate-900', 'Foto, video, atau carousel. Caption maks. 500 karakter.', 'Perlu use case "Threads API" di app Meta (App ID & secret Threads sendiri).'],
        'tiktok' => ['bxl-tiktok', 'text-slate-900', 'Video atau foto (maks. 35). Wajib pilih privasi tiap posting.', 'Sebelum app lolos audit TikTok: hanya bisa ke akun privat dan tampil "hanya saya".'],
        'youtube' => ['bxl-youtube', 'text-red-600', 'Hanya video, diunggah sebagai YouTube Shorts (vertikal, maks. 3 menit).', 'Perlu project Google Cloud dengan YouTube Data API v3 dan OAuth client.'],
    ];
    $btn = 'inline-flex items-center justify-center gap-2 min-h-10 px-4 rounded-xl text-sm font-semibold transition';
@endphp

@section('content')
    <x-page-header title="Kanal posting">
        <x-slot:subtitle>{{ $brand->name }} · konten yang tayang di Instagram ikut terposting otomatis ke kanal yang dicentang saat posting.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}" class="{{ $btn }} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 min-h-11">Kembali ke studio</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        @foreach ($cards as $platform => [$icon, $iconColor, $what, $setup])
            @php($account = $accounts->get($platform))
            <x-card>
                <div class="flex items-start gap-3">
                    <i class='bx {{ $icon }} text-3xl {{ $iconColor }}' aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-slate-900">{{ \App\Models\SocialAccount::labelFor($platform) }}</p>
                            @if ($account)
                                <x-badge color="emerald">Terhubung</x-badge>
                            @elseif (!$configured[$platform])
                                <x-badge color="slate">{{ $platform === 'facebook' ? 'Hubungkan Instagram dulu' : 'Belum diatur' }}</x-badge>
                            @endif
                        </div>
                        <p class="text-sm text-slate-600 mt-0.5">{{ $what }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ $setup }}</p>

                        @if ($account)
                            <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                                <p class="font-semibold text-slate-800">{{ $account->account_name ?: $account->account_id }}</p>
                                <p class="text-xs text-slate-500">Dihubungkan {{ \App\Support\LocalTime::format($account->updated_at) }}{{ $account->platform === 'threads' && $account->token_expires_at ? ' · token diperpanjang otomatis (berlaku s.d. ' . \App\Support\LocalTime::format($account->token_expires_at, 'd M Y') . ')' : '' }}</p>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('instagram.channels.toggle', [$brand, $account]) }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="default_enabled" value="{{ $account->default_enabled ? '0' : '1' }}">
                                    <button class="{{ $btn }} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">
                                        {{ $account->default_enabled ? 'Otomatis dicentang ✓' : 'Tidak otomatis dicentang' }}
                                    </button>
                                </form>
                                @if ($platform === 'facebook')
                                    <form method="POST" action="{{ route('instagram.channels.facebook.pages', $brand) }}">@csrf
                                        <button class="{{ $btn }} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">Ganti Page</button>
                                    </form>
                                @else
                                    <a href="{{ route('instagram.channels.connect', [$brand, $platform]) }}" class="{{ $btn }} border border-slate-300 bg-white text-slate-700 hover:bg-slate-50">Hubungkan ulang</a>
                                @endif
                                <form method="POST" action="{{ route('instagram.channels.disconnect', [$brand, $account]) }}" onsubmit="return confirm('Putuskan {{ \App\Models\SocialAccount::labelFor($platform) }}?')">
                                    @csrf @method('DELETE')
                                    <button class="{{ $btn }} text-red-600 hover:bg-red-50">Putuskan</button>
                                </form>
                            </div>
                        @elseif ($platform === 'facebook')
                            @if ($configured['facebook'])
                                <form method="POST" action="{{ route('instagram.channels.facebook.pages', $brand) }}" class="mt-3">@csrf
                                    <button class="{{ $btn }} bg-brand-600 text-white hover:bg-brand-700">Pilih Facebook Page</button>
                                </form>
                            @endif
                        @else
                            <a href="{{ $configured[$platform] ? route('instagram.channels.connect', [$brand, $platform]) : '#setup' }}"
                                class="mt-3 {{ $btn }} {{ $configured[$platform] ? 'bg-brand-600 text-white hover:bg-brand-700' : 'border border-slate-300 bg-white text-slate-500' }}">
                                {{ $configured[$platform] ? 'Hubungkan ' . \App\Models\SocialAccount::labelFor($platform) : 'Lihat cara mengatur' }}
                            </a>
                        @endif

                        @if ($platform === 'facebook' && $pages)
                            <form method="POST" action="{{ route('instagram.channels.facebook.select', $brand) }}" class="mt-3 space-y-2">
                                @csrf
                                @foreach ($pages as $page)
                                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                        <input type="radio" name="page_id" value="{{ $page['id'] }}" required @checked(count($pages) === 1)>
                                        <span>{{ $page['name'] }}@if ($page['instagram'])<span class="text-xs text-slate-500"> · terhubung ke {{ '@' . $page['instagram'] }}</span>@endif</span>
                                    </label>
                                @endforeach
                                <button class="{{ $btn }} bg-brand-600 text-white hover:bg-brand-700">Pakai Page ini</button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-card>
        @endforeach
    </div>

    <x-card class="mt-6" id="setup">
        <h2 class="font-semibold text-slate-900">Cara mengatur (sekali saja, oleh admin)</h2>
        <div class="mt-3 grid grid-cols-1 lg:grid-cols-2 gap-5 text-sm text-slate-600">
            <div>
                <p class="font-semibold text-slate-800">Facebook Page</p>
                <p>Di developers.facebook.com → Facebook Login for Business → Configurations, tambahkan aset <b>Facebook Pages</b> dan izin <b>pages_show_list, pages_read_engagement, pages_manage_posts</b>. Lalu klik "Hubungkan ulang" Instagram dan pilih Page-nya.</p>
            </div>
            <div>
                <p class="font-semibold text-slate-800">Threads</p>
                <p>Tambah use case "Access the Threads API" di app Meta, izin <b>threads_basic, threads_content_publish</b>. Redirect URI: <code class="text-xs">{{ url('/instagram/kanal/threads/callback') }}</code>. Isi THREADS_APP_ID, THREADS_APP_SECRET, THREADS_REDIRECT_URI di .env.</p>
            </div>
            <div>
                <p class="font-semibold text-slate-800">TikTok</p>
                <p>Buat app di developers.tiktok.com, tambahkan <b>Login Kit</b> dan <b>Content Posting API</b> (aktifkan Direct Post), verifikasi domain <code class="text-xs">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</code> di URL properties. Redirect URI: <code class="text-xs">{{ url('/instagram/kanal/tiktok/callback') }}</code>. Isi TIKTOK_CLIENT_KEY, TIKTOK_CLIENT_SECRET, TIKTOK_REDIRECT_URI. Ajukan audit agar posting bisa publik.</p>
            </div>
            <div>
                <p class="font-semibold text-slate-800">YouTube</p>
                <p>Di Google Cloud Console: aktifkan <b>YouTube Data API v3</b>, atur OAuth consent screen (status "In production"), buat OAuth client tipe Web dengan redirect URI <code class="text-xs">{{ url('/instagram/kanal/youtube/callback') }}</code>. Isi YOUTUBE_CLIENT_ID, YOUTUBE_CLIENT_SECRET, YOUTUBE_REDIRECT_URI.</p>
            </div>
        </div>
        <p class="mt-4 text-xs text-slate-500">Setelah mengubah .env, jalankan <code>php artisan optimize:clear</code>. Jangan kirim isi .env atau secret ke chat.</p>
    </x-card>
@endsection
