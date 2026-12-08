<aside class="w-80 bg-white border-r border-slate-200 flex-shrink-0 flex flex-col fixed md:sticky md:top-0 md:h-screen inset-y-0 left-0 z-50 transition-transform duration-200 -translate-x-full md:translate-x-0" :class="sidebarOpen && '!translate-x-0'">

    <div class="px-5 h-16 flex items-center justify-between gap-2 border-b border-slate-200">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-brand-600 text-white flex items-center justify-center flex-shrink-0">
                <i class='bx bx-layer text-xl' aria-hidden="true"></i>
            </div>
            <div class="min-w-0 leading-tight">
                <span class="block text-sm font-bold text-slate-900">SiteFlow</span>
                <span class="block text-xs text-slate-500 truncate">PT. Exito Bali Digital</span>
            </div>
        </a>
        <button @click="sidebarOpen = false" class="md:hidden inline-flex items-center justify-center w-11 h-11 -mr-2 text-slate-500" aria-label="Tutup menu">
            <i class='bx bx-x text-2xl' aria-hidden="true"></i>
        </button>
    </div>

    @php
        // Workspace riset kompetitor menyorot menu Analisa Kompetitor, bukan Proyek Web & SEO.
        $isCompetitorView = request('view') === 'kompetitor'
            || (request()->routeIs('pages.project-workspace') && filled(request('project'))
                && \App\Models\Project::competitorResearch()->whereKey(request('project'))->exists());
    @endphp
    <nav class="flex-1 px-3 py-4 overflow-y-auto" aria-label="Menu utama">
        @foreach (collect(config('navigation.menu'))->groupBy(fn ($item) => $item['group'] ?? '') as $group => $items)
            <div class="{{ $loop->first ? '' : 'mt-5' }}">
                @if ($group !== '')
                    <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $group }}</p>
                @endif
                <div class="space-y-1">
                    @foreach ($items as $item)
                        @php
                            $isCompetitorMenu = ($item['badge'] ?? null) === 'research';
                            $isActive = $isCompetitorMenu
                                ? $isCompetitorView
                                : (request()->routeIs(...($item['active'] ?? [$item['route']])) && !(($item['route'] ?? null) === 'pages.projects' && $isCompetitorView));
                        @endphp
                        <a href="{{ $isCompetitorMenu ? route('pages.projects', ['view' => 'kompetitor']) : route($item['route']) }}" @click="sidebarOpen = false"
                            @if ($isActive) aria-current="page" @endif
                            class="flex items-center justify-between gap-3 px-3 min-h-11 rounded-lg text-sm transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-500 {{ $isActive ? 'nav-active' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <span class="flex items-center gap-3 min-w-0">
                            <i class='bx {{ $item['icon'] }} text-lg' aria-hidden="true"></i>
                                <span class="flex-1 min-w-0 truncate">{{ $item['label'] }}</span>
                            </span>
                            @switch($item['badge'] ?? null)
                                @case('clients')
                                    <span class="text-[10px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full font-semibold whitespace-nowrap shrink-0">{{ $navigationBadges['client_count'] ?? 0 }}</span>
                                    @break
                                @case('active_projects')
                                    <span class="text-[9px] bg-sky-50 text-sky-600 px-2 py-0.5 rounded-full font-semibold whitespace-nowrap shrink-0 dark:bg-sky-500/15 dark:text-sky-300">{{ $navigationBadges['active_project_count'] ?? 0 }} Aktif</span>
                                    @break
                                @case('seo_dot')
                                    <span class="w-2 h-2 rounded-full bg-purple-500 flex-shrink-0 whitespace-nowrap shrink-0" aria-label="Project SEO"></span>
                                    @break
                                @case('research')
                                    <span class="text-[9px] font-semibold uppercase px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 whitespace-nowrap shrink-0 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30">RISET</span>
                                    @break
                            @endswitch
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    @auth
        <div class="p-3 border-t border-slate-200">
            <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3 py-3 hover:bg-slate-50 transition">
                <span class="w-9 h-9 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 2)) }}
                </span>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</span>
                    <span class="block text-[11px] text-slate-500 truncate">Sanur, Denpasar • Bali</span>
                </span>
                <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0" title="Sistem Aktif"></span>
            </a>
        </div>
    @endauth
</aside>
