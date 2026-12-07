<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <x-app.head />
</head>

<body class="min-h-screen bg-slate-50 dark:bg-slate-950">
    <main class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <section class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-brand-600 to-brand-800 px-12 py-10 xl:px-20 xl:py-14 text-white">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                    <i class='bx bx-layer text-3xl' aria-hidden="true"></i>
                </div>
                <div class="leading-tight">
                    <p class="text-lg font-bold tracking-tight">SiteFlow</p>
                    <p class="text-sm text-indigo-100">PT. Exito Bali Digital</p>
                </div>
            </div>

            <div class="max-w-xl py-12">
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-indigo-100">Dashboard Operasional</p>
                <h1 class="mt-5 text-4xl xl:text-5xl font-bold leading-tight tracking-tight">Kelola klien, proyek Web &amp; SEO, dan tagihan dalam satu dashboard.</h1>
                <ul class="mt-10 space-y-5 text-base text-indigo-50">
                    <li class="flex items-center gap-4"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15"><i class='bx bx-line-chart text-xl' aria-hidden="true"></i></span>Analisa SEO / SXO / GEO / AEO</li>
                    <li class="flex items-center gap-4"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15"><i class='bx bx-palette text-xl' aria-hidden="true"></i></span>Generate Mockup Website dengan AI</li>
                    <li class="flex items-center gap-4"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15"><i class='bx bx-receipt text-xl' aria-hidden="true"></i></span>Finance &amp; pengingat tagihan otomatis</li>
                </ul>
            </div>

            <p class="text-xs text-indigo-100">&copy; {{ date('Y') }} PT. Exito Bali Digital</p>
        </section>

        <section class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-8">
            <div class="w-full max-w-md">
                <div class="lg:hidden mb-8 flex items-center justify-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-brand-600 text-white flex items-center justify-center shadow-sm">
                        <i class='bx bx-layer text-2xl' aria-hidden="true"></i>
                    </div>
                    <div class="leading-tight">
                        <p class="text-base font-bold text-slate-900 dark:text-slate-100">SiteFlow</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">PT. Exito Bali Digital</p>
                    </div>
                </div>
                @yield('content')
            </div>
        </section>
    </main>
</body>

</html>
