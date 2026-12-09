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

        @php
            $periodStart = \App\Support\Period::start();
            $periodIsCurrent = \App\Support\Period::isCurrentMonth();
        @endphp
        {{-- Kalender periode: memilih bulan yang dipakai angka bulanan di Dashboard dan Laporan. --}}
        <div class="relative hidden lg:block"
            x-data="{
                open: false,
                year: {{ $periodStart->year }},
                month: {{ $periodStart->month - 1 }},
                todayY: {{ now()->year }}, todayM: {{ now()->month - 1 }}, todayD: {{ now()->day }},
                names: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'],
                get title() { return this.names[this.month] + ' ' + this.year; },
                get isFuture() { return this.year > this.todayY || (this.year === this.todayY && this.month >= this.todayM); },
                get cells() {
                    const first = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
                    const days = new Date(this.year, this.month + 1, 0).getDate();
                    return Array.from({ length: first }, () => null).concat(Array.from({ length: days }, (_, i) => i + 1));
                },
                isToday(d) { return d === this.todayD && this.month === this.todayM && this.year === this.todayY; },
                shift(n) { const d = new Date(this.year, this.month + n, 1); this.year = d.getFullYear(); this.month = d.getMonth(); },
                get key() { return this.year + '-' + String(this.month + 1).padStart(2, '0'); },
            }">
            <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="dialog"
                class="inline-flex items-center gap-2 min-h-9 px-3 rounded-lg border text-xs transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500 {{ $periodIsCurrent ? 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100' : 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                <i class='bx bx-calendar text-base' aria-hidden="true"></i>
                Periode: {{ \App\Support\Period::label() }}
                <i class='bx bx-chevron-down text-sm' aria-hidden="true"></i>
            </button>

            <div x-show="open" x-cloak x-transition @click.outside="open = false" @keydown.escape.window="open = false"
                role="dialog" aria-label="Pilih periode"
                class="absolute right-0 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg z-50 text-slate-700">
                <div class="flex items-center justify-between mb-3">
                    <button type="button" @click="shift(-1)" class="inline-flex items-center justify-center w-9 h-9 rounded-lg hover:bg-slate-100" aria-label="Bulan sebelumnya">
                        <i class='bx bx-chevron-left text-xl' aria-hidden="true"></i>
                    </button>
                    <span class="text-sm font-semibold text-slate-900" x-text="title"></span>
                    <button type="button" @click="shift(1)" :disabled="isFuture" class="inline-flex items-center justify-center w-9 h-9 rounded-lg hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed" aria-label="Bulan berikutnya">
                        <i class='bx bx-chevron-right text-xl' aria-hidden="true"></i>
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400 mb-1">
                    <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs">
                    <template x-for="(d, i) in cells" :key="i">
                        <span class="h-8 leading-8 rounded-lg" :class="isToday(d) ? 'bg-brand-600 text-white font-semibold' : (d ? 'text-slate-700' : '')" x-text="d ?? ''"></span>
                    </template>
                </div>
                <a :href="'{{ route('period.update') }}?bulan=' + key"
                    class="mt-4 w-full inline-flex items-center justify-center min-h-10 rounded-lg bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    Tampilkan data <span class="ml-1" x-text="title"></span>
                </a>
                @unless ($periodIsCurrent)
                    <a href="{{ route('period.update') }}"
                        class="mt-2 w-full inline-flex items-center justify-center min-h-10 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Kembali ke bulan berjalan
                    </a>
                @endunless
                <p class="mt-3 text-[11px] text-slate-500">Berlaku untuk angka bulanan di Dashboard dan Laporan (omzet, pemasukan, klien baru, grafik 6 bulan).</p>
            </div>
        </div>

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
