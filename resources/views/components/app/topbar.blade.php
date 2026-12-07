<header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 md:px-8">
    <button @click="sidebarOpen = true"
        class="md:hidden inline-flex items-center justify-center gap-2 min-h-11 min-w-11 px-1 text-slate-600 flex-shrink-0" aria-label="Buka menu">
        <i class='bx bx-menu text-2xl' aria-hidden="true"></i>
        <span class="text-sm font-semibold">Menu</span>
    </button>

    <nav class="hidden md:flex items-center gap-2 text-sm min-w-0" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="text-slate-500 hover:text-slate-800">SiteFlow</a>
        <i class='bx bx-chevron-right text-slate-400' aria-hidden="true"></i>
        <span class="font-medium text-slate-800 truncate">@yield('title', 'Dashboard')</span>
    </nav>

    <div class="flex-1 md:hidden"></div>

    <div class="flex items-center gap-2 md:gap-3 text-slate-500 flex-shrink-0">
        <button type="button"
            x-data="{
                dark: document.documentElement.classList.contains('dark'),
                toggle() {
                    this.dark = !this.dark;
                    document.documentElement.classList.toggle('dark', this.dark);
                    try { localStorage.setItem('siteflow-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
                }
            }"
            @click="toggle()"
            :aria-label="dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
            :title="dark ? 'Mode terang' : 'Mode gelap'"
            class="inline-flex items-center justify-center w-11 h-11 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500">
            <i class='bx text-xl' :class="dark ? 'bx-sun' : 'bx-moon'" aria-hidden="true"></i>
        </button>

        <span class="hidden lg:inline-flex items-center gap-2 min-h-9 px-3 rounded-lg border border-slate-200 bg-slate-50 text-xs text-slate-600">
            <i class='bx bx-calendar text-base' aria-hidden="true"></i>
            Periode: {{ now()->locale('id')->translatedFormat('F Y') }}
        </span>

        <a href="{{ route('pages.request') }}"
            class="hidden sm:inline-flex items-center gap-2 min-h-11 px-4 rounded-lg bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
            <i class='bx bx-plus text-lg' aria-hidden="true"></i>
            Klien Baru
        </a>

        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                aria-label="Menu akun" class="inline-flex items-center justify-center w-11 h-11">
                <img src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'Guest') }}&background=4f46e5&color=fff"
                    class="w-8 h-8 rounded-full" alt="Foto profil {{ auth()->user()->name ?? 'Guest' }}">
            </button>

            <div x-show="open" @click.outside="open = false" x-cloak x-transition
                class="absolute right-0 mt-3 w-40 bg-white rounded-xl border border-slate-200 shadow-lg p-2 z-50">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-2 px-3 min-h-11 rounded-md text-sm font-semibold text-red-700 hover:bg-red-50 transition">
                        <i class='bx bx-log-out text-lg'></i>
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
