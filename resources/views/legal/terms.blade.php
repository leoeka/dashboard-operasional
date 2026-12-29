@extends('legal._layout')
@section('title', 'Syarat Layanan')

@php($company = config('services.legal.company'))
@php($email = config('services.legal.email'))

@section('content')
    <h1>Syarat Layanan</h1>
    <p class="meta">Dashboard Operasional · {{ $company }} · berlaku sejak {{ config('services.legal.effective_date') }}</p>

    <div class="summary">
        <p><strong>Summary (English):</strong> Dashboard Operasional is an internal tool of {{ $company }}. It may only be used by
            authorised team members, and only with social media accounts whose owners have given permission. Content is
            published only after approval. Each platform's own terms continue to apply.</p>
    </div>

    <h2>1. Pengguna</h2>
    <p>Aplikasi ini hanya untuk tim {{ $company }} yang memiliki akun dashboard. Akun tidak boleh dipinjamkan.</p>

    <h2>2. Akun yang dihubungkan</h2>
    <p>Akun media sosial hanya boleh dihubungkan oleh pemiliknya atau orang yang diberi izin tertulis oleh pemilik
        (misalnya klien yang menyerahkan pengelolaan akun). Izin dapat dicabut kapan saja dengan memutus koneksi.</p>

    <h2>3. Konten</h2>
    <p>Konten diposting hanya setelah disetujui. Tim bertanggung jawab memastikan konten tidak melanggar hak cipta,
        hukum yang berlaku, maupun aturan platform. Draf yang dibantu AI wajib diperiksa manusia sebelum dipakai.</p>

    <h2>4. Aturan platform</h2>
    <p>Penggunaan fitur yang terhubung ke Instagram, Facebook, Threads, TikTok, dan YouTube juga tunduk pada ketentuan
        masing-masing platform, termasuk <a href="https://www.youtube.com/t/terms" target="_blank" rel="noopener">Ketentuan Layanan YouTube</a>.</p>

    <h2>5. Ketersediaan</h2>
    <p>Layanan disediakan apa adanya. Fitur yang bergantung pada platform pihak ketiga dapat berubah atau terhenti bila
        platform mengubah aturannya.</p>

    <h2>6. Privasi</h2>
    <p>Pengelolaan data dijelaskan di <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.</p>

    <h2>7. Kontak</h2>
    <p>{{ $company }} · <a href="mailto:{{ $email }}">{{ $email }}</a></p>
@endsection
