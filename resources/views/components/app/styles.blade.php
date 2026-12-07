<style>
    body {
        font-family: 'Inter', sans-serif;
        background: #F8FAFC;
    }

    .font-mono { font-variant-numeric: tabular-nums; }
    main .rounded-md { border-radius: .75rem; }
    main input[class]:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]),
    main select[class], main textarea[class] {
        border-color: #cbd5e1;
        border-radius: .75rem;
    }

    main table[class] {
        border-collapse: separate;
        border-spacing: 0;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        overflow: hidden;
    }
    main table thead tr[class] { background-color: #f8fafc; }
    main table thead th[class] {
        padding-top: .875rem;
        padding-bottom: .875rem;
        color: #64748b;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
    }
    main table tbody tr { transition: background-color .15s ease; }
    main table tbody tr[class]:hover { background-color: #f8fafc; }
    main table tbody td[class] { padding-top: 1rem; padding-bottom: 1rem; }

    {{-- Diunduh dari CDN, jadi Alpine sempat render DOM sebelum x-cloak dipasang.
         Tanpa aturan ini overlay mobile dan dropdown akun berkedip saat muat. --}}
    [x-cloak] {
        display: none !important;
    }

    .nav-active {
        color: #4338ca;
        background: #EEF2FF;
        font-weight: 600;
    }

    {{-- ===================================================================
         MODE GELAP
         Halaman lama belum memakai kelas dark:, jadi warnanya dibalik di sini
         secara global. Tidak ada file halaman yang perlu disunting.
         Selektor diawali html.dark agar lebih kuat dari kelas Tailwind biasa.
         =================================================================== --}}
    html.dark { color-scheme: dark; }
    html.dark body { background: #020617; color: #e2e8f0; }

    html.dark .nav-active { color: #c7d2fe; background: rgba(99, 102, 241, .18); }

    html.dark main table[class] { border-color: #1e293b; }
    html.dark main table thead tr[class] { background-color: #111c31; }
    html.dark main table thead th[class] { color: #94a3b8; }
    html.dark main table tbody tr[class]:hover { background-color: #111c31; }

    /* Latar */
    html.dark .bg-white { background-color: #0f172a !important; }
    html.dark .bg-slate-50, html.dark .bg-gray-50 { background-color: #111c31 !important; }
    html.dark .bg-slate-100, html.dark .bg-gray-100 { background-color: #1e293b !important; }
    html.dark .bg-slate-200, html.dark .bg-gray-200 { background-color: #334155 !important; }
    html.dark .hover\:bg-slate-50:hover, html.dark .hover\:bg-gray-50:hover,
    html.dark .hover\:bg-slate-100:hover { background-color: #1e293b !important; }

    /* Garis */
    html.dark .border-slate-100, html.dark .border-slate-200, html.dark .border-gray-100,
    html.dark .border-gray-200 { border-color: #1e293b !important; }
    html.dark .border-slate-300, html.dark .border-slate-400, html.dark .border-slate-500,
    html.dark .border-gray-300 { border-color: #334155 !important; }
    html.dark .divide-slate-100 > * + *, html.dark .divide-slate-200 > * + *,
    html.dark .divide-gray-100 > * + *, html.dark .divide-gray-200 > * + * { border-color: #1e293b !important; }

    html.dark .border-purple-200, html.dark .border-indigo-200, html.dark .border-blue-200 { border-color: rgba(129, 140, 248, .35) !important; }
    html.dark .border-amber-200, html.dark .border-orange-200 { border-color: rgba(251, 191, 36, .35) !important; }
    html.dark .border-emerald-200, html.dark .border-green-200 { border-color: rgba(52, 211, 153, .35) !important; }
    html.dark .border-pink-200, html.dark .border-red-200 { border-color: rgba(248, 113, 113, .35) !important; }

    /* Teks */
    html.dark .text-slate-900, html.dark .text-gray-900, html.dark .text-black { color: #f1f5f9 !important; }
    html.dark .text-slate-800, html.dark .text-gray-800 { color: #e2e8f0 !important; }
    html.dark .text-slate-700, html.dark .text-gray-700 { color: #cbd5e1 !important; }
    html.dark .text-slate-600, html.dark .text-gray-600,
    html.dark .text-slate-500, html.dark .text-gray-500 { color: #94a3b8 !important; }
    html.dark .text-slate-400, html.dark .text-gray-400 { color: #64748b !important; }
    html.dark .hover\:text-slate-900:hover, html.dark .hover\:text-slate-800:hover { color: #f8fafc !important; }

    /* Latar warna lembut (badge, kartu status, alert) */
    html.dark .bg-brand-50, html.dark .bg-indigo-50, html.dark .bg-blue-50, html.dark .bg-blue-100,
    html.dark .bg-purple-50, html.dark .bg-purple-100 { background-color: rgba(99, 102, 241, .16) !important; }
    html.dark .bg-emerald-50, html.dark .bg-emerald-100, html.dark .bg-green-50, html.dark .bg-green-100 { background-color: rgba(16, 185, 129, .15) !important; }
    html.dark .bg-amber-50, html.dark .bg-amber-100, html.dark .bg-yellow-50, html.dark .bg-yellow-100,
    html.dark .bg-orange-50, html.dark .bg-orange-100 { background-color: rgba(245, 158, 11, .15) !important; }
    html.dark .bg-red-50, html.dark .bg-red-100, html.dark .bg-rose-50, html.dark .bg-pink-50,
    html.dark .bg-pink-100, html.dark .hover\:bg-red-50:hover { background-color: rgba(239, 68, 68, .15) !important; }

    html.dark .text-brand-600, html.dark .text-brand-700, html.dark .text-indigo-600, html.dark .text-indigo-700,
    html.dark .text-blue-600, html.dark .text-blue-700, html.dark .text-purple-700 { color: #a5b4fc !important; }
    html.dark .text-emerald-600, html.dark .text-emerald-700, html.dark .text-green-700 { color: #6ee7b7 !important; }
    html.dark .text-amber-600, html.dark .text-amber-700, html.dark .text-amber-800, html.dark .text-orange-700 { color: #fcd34d !important; }
    html.dark .text-red-600, html.dark .text-red-700, html.dark .text-pink-700 { color: #fca5a5 !important; }

    /* Form */
    html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]),
    html.dark select, html.dark textarea {
        background-color: #0b1324;
        color: #e2e8f0;
        border-color: #334155;
    }
    html.dark input::placeholder, html.dark textarea::placeholder { color: #64748b !important; }
    html.dark main input[class]:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]),
    html.dark main select[class], html.dark main textarea[class] { border-color: #334155; }

    /* Bayangan lebih halus di latar gelap */
    html.dark .shadow, html.dark .shadow-sm, html.dark .shadow-md, html.dark .shadow-lg {
        box-shadow: 0 1px 2px rgba(0, 0, 0, .5) !important;
    }
</style>
