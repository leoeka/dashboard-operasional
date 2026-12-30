<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'Dashboard') | SiteFlow</title>
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- Pasang tema sebelum halaman digambar supaya mode gelap tidak berkedip putih saat muat. --}}
<script>
    (function () {
        var theme = null;
        try { theme = localStorage.getItem('siteflow-theme'); } catch (e) {}
        if (theme === 'dark' || (theme === null && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    })();
</script>

<script src="https://cdn.tailwindcss.com"></script>
<script defer src="https://unpkg.com/alpinejs@3.14.1/dist/cdn.min.js"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'sans-serif'],
                    mono: ['Inter', 'sans-serif']
                },
                colors: {
                    {{-- Warna aksi mengikuti desain SiteFlow baru (indigo).
                         Untuk kembali ke biru lama: 50 #eef4ff, 500 #3b6fe0, 600 #2f5bc4, 700 #25489c. --}}
                    brand: {
                        50: '#eef2ff',
                        100: '#e0e7ff',
                        500: '#6366f1',
                        600: '#4f46e5',
                        700: '#4338ca',
                        800: '#3730a3'
                    }
                }
            }
        }
    }
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
    rel="stylesheet">
<link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

<x-app.styles />
<x-app.motion />
