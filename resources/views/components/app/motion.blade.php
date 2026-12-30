{{-- ===================================================================
     GERAK & UMPAN BALIK
     Lapisan animasi global: halaman muncul halus, tombol bereaksi saat
     disentuh, kartu yang bisa diklik terangkat, dan garis progres di atas
     saat pindah halaman. Hanya CSS + sedikit JS; tidak ada halaman yang
     perlu disunting. Dimatikan otomatis bila pengguna memilih "kurangi
     gerakan" di pengaturan perangkatnya.
     =================================================================== --}}
<style>
    :root {
        --ease-out: cubic-bezier(.22, 1, .36, 1);
        --ease-spring: cubic-bezier(.34, 1.56, .64, 1);
    }

    /* ---------- Halaman muncul bertahap ---------- */
    @keyframes ui-rise {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: none; }
    }
    main > div > * {
        animation: ui-rise .45s var(--ease-out) both;
    }
    main > div > *:nth-child(2) { animation-delay: .04s; }
    main > div > *:nth-child(3) { animation-delay: .08s; }
    main > div > *:nth-child(4) { animation-delay: .12s; }
    main > div > *:nth-child(5) { animation-delay: .16s; }
    main > div > *:nth-child(n+6) { animation-delay: .2s; }

    /* Daftar & grid kartu ikut muncul berurutan */
    main .grid > .ui-card, main .grid > a, main .space-y-3 > a, main .space-y-4 > .ui-card {
        animation: ui-rise .4s var(--ease-out) both;
    }
    main .grid > :nth-child(2), main .space-y-3 > :nth-child(2), main .space-y-4 > :nth-child(2) { animation-delay: .05s; }
    main .grid > :nth-child(3), main .space-y-3 > :nth-child(3), main .space-y-4 > :nth-child(3) { animation-delay: .1s; }
    main .grid > :nth-child(4), main .space-y-3 > :nth-child(4), main .space-y-4 > :nth-child(4) { animation-delay: .15s; }
    main .grid > :nth-child(n+5), main .space-y-3 > :nth-child(n+5), main .space-y-4 > :nth-child(n+5) { animation-delay: .2s; }

    /* ---------- Tombol ---------- */
    main button:not(:disabled), main a[class*="rounded-xl"], main a[class*="rounded-lg"], main a[class*="rounded-md"],
    header button, header a[class*="rounded"] {
        transition: transform .18s var(--ease-out), box-shadow .2s ease, background-color .2s ease, color .2s ease, border-color .2s ease;
    }
    main button:not(:disabled):hover, main a[class*="min-h-"][class*="rounded"]:hover,
    header a[class*="bg-brand"]:hover, header button:hover {
        transform: translateY(-1px);
    }
    main button:not(:disabled):active, main a[class*="min-h-"]:active, header button:active, header a[class*="rounded"]:active {
        transform: translateY(0) scale(.97);
        transition-duration: .06s;
    }

    /* Tombol utama: gradasi lembut, kilau saat disorot, bayangan berwarna */
    .bg-brand-600 {
        background-image: linear-gradient(135deg, #6366f1 0%, #4f46e5 55%, #4338ca 100%);
        background-size: 200% 100%;
        background-position: 0% 0%;
    }
    button.bg-brand-600, a.bg-brand-600 {
        position: relative; overflow: hidden; isolation: isolate;
        box-shadow: 0 1px 2px rgba(67, 56, 202, .25), inset 0 1px 0 rgba(255, 255, 255, .15);
    }
    button.bg-brand-600:not(:disabled):hover, a.bg-brand-600:hover {
        background-position: 100% 0%;
        box-shadow: 0 8px 20px -6px rgba(79, 70, 229, .55), inset 0 1px 0 rgba(255, 255, 255, .2);
    }
    button.bg-brand-600::after, a.bg-brand-600::after {
        content: '';
        position: absolute;
        inset: 0;
        z-index: -1;
        background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .28) 50%, transparent 70%);
        transform: translateX(-120%);
        transition: transform .7s var(--ease-out);
        pointer-events: none;
    }
    button.bg-brand-600:not(:disabled):hover::after, a.bg-brand-600:hover::after { transform: translateX(120%); }

    /* Tombol gelap & bergaris */
    main .bg-slate-800:not(:disabled):hover { box-shadow: 0 8px 18px -8px rgba(15, 23, 42, .5); }
    main button[class*="border-slate-3"]:not(:disabled):hover, main a[class*="border-slate-3"]:hover,
    main a[class*="border-slate-2"][class*="rounded-xl"]:hover {
        border-color: #a5b4fc;
        box-shadow: 0 6px 16px -10px rgba(79, 70, 229, .45);
    }

    /* Ikon di dalam tombol sedikit bergerak saat disorot */
    main button:not(:disabled):hover > .bx, main a[class*="rounded"]:hover > .bx {
        transform: translateX(1px) scale(1.08);
    }
    main button .bx, main a .bx { transition: transform .2s var(--ease-spring); }
    main a:hover > .bx-plus, main button:hover > .bx-plus { transform: rotate(90deg) scale(1.1); }

    /* ---------- Kartu ---------- */
    .ui-card { transition: box-shadow .25s ease, border-color .25s ease, transform .25s var(--ease-out); }
    main .ui-card:hover { box-shadow: 0 10px 30px -18px rgba(15, 23, 42, .25); }
    /* Kartu yang bisa diklik (dibungkus link) benar-benar terangkat */
    main a > .ui-card:hover, main a.ui-card:hover, main a[class*="rounded-2xl"][class*="border"]:hover {
        transform: translateY(-3px);
        border-color: #c7d2fe;
        box-shadow: 0 16px 32px -18px rgba(79, 70, 229, .4);
    }
    main a[class*="rounded-2xl"][class*="border"] { transition: transform .25s var(--ease-out), box-shadow .25s ease, border-color .25s ease; }

    /* ---------- Tab aktif & menu samping ---------- */
    main nav a, main [class*="bg-slate-100"][class*="p-1"] > a {
        transition: background-color .2s ease, color .2s ease, box-shadow .2s ease, transform .18s var(--ease-out);
    }
    main nav a[aria-current="page"], main [class*="bg-slate-100"][class*="p-1"] > a.bg-white {
        animation: ui-pop .3s var(--ease-spring);
    }
    @keyframes ui-pop { from { transform: scale(.94); } to { transform: none; } }

    aside nav a { transition: background-color .2s ease, color .2s ease, padding-left .2s var(--ease-out); }
    aside nav a:hover:not(.nav-active) { padding-left: 1rem; }
    aside nav a .bx { transition: transform .25s var(--ease-spring); }
    aside nav a:hover .bx { transform: scale(1.15) rotate(-6deg); }
    .nav-active { position: relative; }
    .nav-active::before {
        content: '';
        position: absolute;
        left: 0; top: 22%; bottom: 22%;
        width: 3px;
        border-radius: 0 3px 3px 0;
        background: linear-gradient(#818cf8, #4f46e5);
        animation: ui-bar .35s var(--ease-spring);
    }
    @keyframes ui-bar { from { transform: scaleY(0); } to { transform: none; } }

    /* ---------- Isian form ---------- */
    main input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]),
    main select, main textarea {
        transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
    }
    main input:not([type="checkbox"]):not([type="radio"]):focus, main select:focus, main textarea:focus {
        outline: none;
        border-color: #818cf8 !important;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, .15);
    }
    main input[type="checkbox"], main input[type="radio"] { transition: transform .15s var(--ease-spring); }
    main input[type="checkbox"]:active, main input[type="radio"]:active { transform: scale(.85); }

    /* ---------- Penanda jumlah & status ---------- */
    @keyframes ui-ping {
        0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, .45); }
        70% { box-shadow: 0 0 0 6px rgba(245, 158, 11, 0); }
        100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
    }
    a .rounded-full.bg-amber-100, nav .rounded-full.bg-amber-100 { animation: ui-ping 2.4s ease-out infinite; }
    .bx-loader-alt.bx-spin, .bx-spin { animation-duration: .9s; }

    /* Ikon kosong melayang pelan supaya halaman kosong tidak terasa mati */
    @keyframes ui-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-5px); } }
    .ui-empty-icon { animation: ui-float 3.2s ease-in-out infinite; background-image: linear-gradient(135deg, #eef2ff, #f1f5f9); color: #6366f1 !important; }

    /* Pesan sukses/gagal masuk dari atas */
    @keyframes ui-drop { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: none; } }
    main [class*="bg-emerald-50"][class*="text-emerald-7"], main [class*="bg-red-50"][class*="text-red-7"] {
        animation: ui-drop .4s var(--ease-out) both;
    }

    /* ---------- Garis progres saat pindah halaman ---------- */
    #ui-progress {
        position: fixed; top: 0; left: 0; right: 0; height: 3px; z-index: 9999;
        transform-origin: 0 50%; transform: scaleX(0); opacity: 0;
        background: linear-gradient(90deg, #818cf8, #4f46e5, #a855f7);
        box-shadow: 0 0 10px rgba(99, 102, 241, .6);
        pointer-events: none;
    }
    #ui-progress.is-on { opacity: 1; animation: ui-load 8s cubic-bezier(.1, .7, .1, 1) forwards; }
    @keyframes ui-load { from { transform: scaleX(0); } 20% { transform: scaleX(.45); } to { transform: scaleX(.92); } }

    /* ---------- Mode gelap ---------- */
    html.dark main .ui-card:hover { box-shadow: 0 10px 30px -18px rgba(0, 0, 0, .8); }
    html.dark main a > .ui-card:hover, html.dark main a[class*="rounded-2xl"][class*="border"]:hover { border-color: rgba(129, 140, 248, .5) !important; }
    html.dark .ui-empty-icon { background-image: linear-gradient(135deg, rgba(99, 102, 241, .2), #1e293b); color: #a5b4fc !important; }

    /* ---------- Hormati "kurangi gerakan" ---------- */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: .01ms !important;
        }
    }
</style>

<script>
    (() => {
        const start = () => {
            let bar = document.getElementById('ui-progress');
            if (!bar) {
                bar = document.createElement('div');
                bar.id = 'ui-progress';
                document.body.appendChild(bar);
            }
            bar.classList.remove('is-on');
            void bar.offsetWidth;
            bar.classList.add('is-on');
        };
        const stop = () => document.getElementById('ui-progress')?.classList.remove('is-on');
        // Unduhan (CSV/PDF) tidak memuat halaman baru: sembunyikan garis setelah beberapa detik.
        document.addEventListener('animationend', (e) => { if (e.target.id === 'ui-progress') stop(); });

        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const href = link.getAttribute('href') || '';
            if (link.target === '_blank' || link.hasAttribute('download') || href.startsWith('#') || href.startsWith('javascript:')
                || href.startsWith('mailto:') || href.startsWith('tel:') || link.origin !== location.origin) return;
            if (/\/(ekspor|export|pdf|lampiran|bukti)(\/|\?|$)/i.test(link.pathname)) return;
            start();
        });
        document.addEventListener('submit', (e) => {
            if (!e.defaultPrevented && !e.target.hasAttribute('data-no-progress')) start();
        });
        window.addEventListener('pageshow', stop);
    })();
</script>
