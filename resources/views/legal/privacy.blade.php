@extends('legal._layout')
@section('title', 'Kebijakan Privasi')

@php($company = config('services.legal.company'))
@php($email = config('services.legal.email'))

@section('content')
    <h1>Kebijakan Privasi</h1>
    <p class="meta">Dashboard Operasional · {{ $company }} · berlaku sejak {{ config('services.legal.effective_date') }}</p>

    <div class="summary">
        <p><strong>Summary (English):</strong> Dashboard Operasional is an internal tool operated by {{ $company }} to manage
            social media and websites for the company and its clients. When an account owner connects Instagram, Facebook,
            Threads, TikTok or YouTube, we store only the account ID, name and access tokens (encrypted) needed to publish
            content they approve, read statistics, and reply to comments and messages. We never store passwords, never sell
            data, and delete it when the account is disconnected or on request to {{ $email }}.</p>
    </div>

    <h2>1. Tentang layanan ini</h2>
    <p>Dashboard Operasional adalah aplikasi internal milik {{ $company }} untuk mengelola pekerjaan pemasaran digital:
        perencanaan dan posting konten media sosial, analisis SEO, serta pemeliharaan website, baik untuk perusahaan sendiri
        maupun klien yang memberi izin. Aplikasi ini hanya dipakai oleh tim {{ $company }}.</p>

    <h2>2. Data yang kami terima</h2>
    <p>Saat pemilik akun menghubungkan akunnya melalui halaman login resmi platform (Meta, TikTok, atau Google), kami menerima:</p>
    <ul>
        <li>ID dan nama akun (Instagram, Facebook Page, Threads, TikTok, atau channel YouTube);</li>
        <li>token akses dan token pembaruan yang diberikan platform, disimpan dalam bentuk terenkripsi;</li>
        <li>konten yang kami posting atas persetujuan pemilik akun (teks, gambar, video);</li>
        <li>statistik postingan, komentar, dan pesan langsung pada akun yang terhubung, bila izinnya diberikan.</li>
    </ul>
    <p>Kami <strong>tidak pernah</strong> meminta atau menyimpan password akun media sosial.</p>

    <h2>3. Cara kami memakai data</h2>
    <ul>
        <li>Memposting konten yang sudah disetujui tim dan pemilik akun ke akun yang dipilih;</li>
        <li>Menampilkan statistik performa konten di dashboard internal;</li>
        <li>Membaca dan membalas komentar atau pesan atas nama pemilik akun;</li>
        <li>Memperpanjang token secara otomatis agar koneksi tidak terputus.</li>
    </ul>
    <p>Kami tidak menjual data, tidak memakainya untuk iklan, dan tidak membagikannya kepada pihak lain di luar yang disebut di bawah.</p>

    <h2>4. Pihak ketiga</h2>
    <ul>
        <li><strong>Meta</strong> (Instagram, Facebook, Threads), <strong>TikTok</strong>, dan <strong>Google/YouTube</strong>:
            menerima konten yang kami posting melalui API resmi masing-masing.</li>
        <li><strong>Penyedia AI</strong> (Anthropic Claude, Google Gemini): menerima teks brief, topik, dan draf caption untuk
            membantu menyusun konten. Token akun dan data pribadi pengguna tidak dikirim ke penyedia AI.</li>
    </ul>

    <h2>5. YouTube</h2>
    <p>Fitur YouTube memakai YouTube API Services. Dengan menghubungkan channel YouTube, Anda juga tunduk pada
        <a href="https://www.youtube.com/t/terms" target="_blank" rel="noopener">Ketentuan Layanan YouTube</a> dan
        <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Kebijakan Privasi Google</a>.
        Akses dapat dicabut kapan saja melalui
        <a href="https://security.google.com/settings/security/permissions" target="_blank" rel="noopener">halaman izin akun Google</a>.</p>

    <h2>6. Penyimpanan dan keamanan</h2>
    <p>Data disimpan di server {{ $company }}. Token akses dienkripsi dan tidak ditampilkan kepada pengguna dashboard.
        Akses ke dashboard dibatasi untuk akun tim yang terdaftar.</p>

    <h2 id="hapus-data">7. Menghapus data</h2>
    <p>Data akun disimpan selama akun terhubung. Untuk menghapusnya:</p>
    <ul>
        <li>Putuskan koneksi akun di menu <em>Kanal posting</em> / <em>Instagram Studio</em> pada dashboard; token langsung dihapus; atau</li>
        <li>Cabut akses aplikasi dari pengaturan platform (Meta: Pengaturan → Aplikasi dan situs web; TikTok: Pengaturan → Keamanan → Aplikasi;
            Google: halaman izin akun); atau</li>
        <li>Kirim permintaan ke <a href="mailto:{{ $email }}">{{ $email }}</a>. Kami menghapus data terkait paling lambat 30 hari setelah permintaan diterima.</li>
    </ul>
    <p>Postingan yang sudah tayang di platform tetap ada di platform tersebut dan dapat dihapus langsung oleh pemilik akun.</p>

    <h2>8. Perubahan kebijakan</h2>
    <p>Kebijakan ini dapat diperbarui. Tanggal berlaku di atas akan diubah setiap ada perubahan.</p>

    <h2>9. Kontak</h2>
    <p>{{ $company }} · <a href="mailto:{{ $email }}">{{ $email }}</a></p>
@endsection
