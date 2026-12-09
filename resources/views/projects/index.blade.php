@extends('layouts.app')
@section('title', request('view') === 'kompetitor' ? 'Analisa Kompetitor' : 'Proyek Web & SEO')

@section('content')

    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ request('view') === 'kompetitor' ? 'Analisa Kompetitor' : 'Proyek Web & SEO' }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ request('view') === 'kompetitor' ? 'Riset SEO website pesaing, terpisah dari data dan laporan klien.' : 'Pelacakan tahapan pengerjaan proyek klien secara transparan.' }}</p>
        </div>
        @if (request('view') === 'kompetitor')
            <a href="{{ route('pages.seo-analysis', array_filter(['type' => 'competitor', 'client' => request('client')])) }}#generate-audit"
                class="inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-xl bg-amber-500 text-sm font-semibold text-white hover:bg-amber-600 transition whitespace-nowrap">
                <i class='bx bx-plus text-lg' aria-hidden="true"></i> Riset Kompetitor Baru
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="mb-6 px-4 py-3 rounded-md bg-emerald-50 text-emerald-700 text-sm">{{ session('success') }}</div>
    @endif

    @if (request('view') === 'kompetitor')
        {{-- 1. Riset kompetitor mandiri (dibuat dari Project SEO Exito -> Kompetitor). --}}
        <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
            <div>
                <h2 class="text-base font-bold text-slate-900">Riset Kompetitor</h2>
                <p class="text-xs text-slate-500 mt-0.5">Analisa SEO website pesaing, dikelompokkan per klien Exito.</p>
            </div>
            @if ($competitorProjects->isNotEmpty() || request('client'))
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="view" value="kompetitor">
                    <select name="client" onchange="this.form.submit()" aria-label="Filter klien"
                        class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-700">
                        <option value="">Semua klien</option>
                        @foreach (\App\Models\Client::whereIn('id', \App\Models\Project::competitorResearch()->select('competitor_for_client_id'))->orderBy('company_name')->get(['id', 'company_name']) as $filterClient)
                            <option value="{{ $filterClient->id }}" @selected((int) request('client') === $filterClient->id)>{{ $filterClient->company_name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @forelse ($competitorProjects->groupBy(fn ($competitor) => $competitor->competitorForClient?->company_name ?? 'Tanpa klien') as $clientName => $competitors)
            <div class="mb-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Kompetitor dari {{ $clientName }}</p>
                <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4">
                    @foreach ($competitors as $competitor)
                        <x-card class="p-5 hover:shadow-md transition">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-bold text-slate-900 break-words">{{ $competitor->client_name }}</p>
                                <span class="shrink-0 rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-amber-700">Kompetitor</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 break-all">{{ $competitor->seo_requirements['target_url'] ?? '-' }}</p>
                            <p class="text-xs text-slate-400 mt-1">Diperbarui {{ $competitor->updated_at->copy()->timezone(config('finance.timezone', 'Asia/Makassar'))->locale('id')->translatedFormat('d M Y H.i') }} WITA</p>
                            <a href="{{ route('pages.project-workspace', ['project' => $competitor->id]) }}"
                                class="mt-4 min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600 transition">
                                <i class='bx bx-bar-chart-alt-2'></i> Buka Riset
                            </a>
                        </x-card>
                    @endforeach
                </div>
            </div>
        @empty
            <x-card class="mb-6 py-10 text-center text-sm text-slate-500">
                Belum ada riset kompetitor.
                <a href="{{ route('pages.seo-analysis', ['type' => 'competitor']) }}#generate-audit" class="text-brand-600 font-semibold hover:underline">Mulai riset kompetitor</a>
                dari Project SEO Exito dengan memilih <strong>Kompetitor (riset)</strong>.
            </x-card>
        @endforelse

        {{-- 2. Kompetitor pembanding yang dipilih di workspace klien (fitur lama). Hanya tampil
             bila sudah ada pilihan, dan yang ditampilkan adalah daftar kompetitornya, bukan proyek klien. --}}
        @if ($seoProjects->isNotEmpty())
            <div class="mt-8 mb-3">
                <h2 class="text-base font-bold text-slate-900">Kompetitor Pembanding di Workspace Klien</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kompetitor yang dipilih di tab Peringkat Kata Kunci milik klien dan dipakai di SEO Proposal klien.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4 mb-5">
                @foreach ($seoProjects as $project)
                    <x-card class="p-5 hover:shadow-md transition">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kompetitor dari {{ $project->client?->company_name ?? $project->client_name }}</p>
                        <ul class="mt-2 space-y-1 text-sm text-slate-800">
                            @foreach ((array) $project->seo_requirements['selected_competitors'] as $competitorUrl)
                                <li class="break-all"><i class='bx bx-target-lock text-amber-500 mr-1' aria-hidden="true"></i>{{ preg_replace('#^https?://(www\.)?#', '', rtrim((string) $competitorUrl, '/')) }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('pages.project-workspace', ['project' => $project->id]) }}#analisis"
                            class="mt-4 min-h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-white border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Buka workspace klien
                        </a>
                    </x-card>
                @endforeach
            </div>
        @endif
    @else
    <x-card padding="p-4" class="mb-4">
        <div class="flex flex-wrap gap-2 mb-4">
            @foreach (['' => 'Semua Jenis Proyek', 'request' => 'Request', 'in_progress' => 'In Progress', 'completed' => 'Selesai'] as $filterStatus => $filterLabel)
                <a href="{{ route('pages.projects', array_filter(['status' => $filterStatus, 'search' => request('search'), 'category' => request('category')])) }}"
                    class="inline-flex min-h-9 items-center px-3 rounded-full text-xs font-semibold transition {{ request('status', '') === $filterStatus ? 'bg-brand-600 text-white' : 'bg-slate-50 text-slate-600 hover:bg-brand-50' }}">{{ $filterLabel }}</a>
            @endforeach
        </div>
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="min-h-11 flex items-center gap-2 bg-slate-50 rounded-md px-3 flex-1 min-w-0">
                <i class='bx bx-search text-slate-600'></i>
                <input type="text" name="search" value="{{ request('search') }}" aria-label="Cari project"
                    placeholder="Cari nama proyek atau klien..."
                    class="bg-transparent outline-none text-sm w-full min-h-11 text-slate-600">
            </div>
            <select name="category" onchange="this.form.submit()" aria-label="Filter kategori website"
                class="min-h-11 bg-slate-50 text-slate-600 text-sm rounded-md px-3 py-2 outline-none">
                <option value="">Semua Kategori</option>
                @foreach (config('website_categories', []) as $categoryKey => $category)
                    <option value="{{ $categoryKey }}" @selected(request('category') === $categoryKey)>{{ $category['label'] }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()"
                class="min-h-11 bg-slate-50 text-slate-600 text-sm rounded-md px-3 py-2 outline-none">
                <option value="">Semua Status</option>
                <option value="request" @selected(request('status') === 'request')>Permintaan</option>
                <option value="in_progress" @selected(request('status') === 'in_progress')>Dalam Proses</option>
                <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
            </select>
        </form>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-4 mb-5">
        @forelse ($projects as $project)
            <x-card class="p-5 hover:shadow-md transition">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <x-badge :color="$project->wants_seo ? 'purple' : 'blue'">{{ $project->wants_seo ? 'Optimasi SEO' : 'Pembuatan Web' }}</x-badge>
                    @php $projectStatusColor = ['request' => 'amber', 'in_progress' => 'blue', 'completed' => 'emerald'][$project->status] ?? 'slate'; @endphp
                    <x-badge :color="$projectStatusColor">{{ ['request' => 'Permintaan', 'in_progress' => 'Dalam Proses', 'completed' => 'Selesai'][$project->status] ?? $project->statusLabel() }}</x-badge>
                </div>
                <a href="{{ route('pages.projects.show', $project) }}" class="font-bold text-slate-900 hover:text-brand-600">{{ $project->name }}</a>
                <p class="text-xs text-slate-500 mt-1"><i class='bx bx-buildings mr-1'></i>{{ $project->client_name }} · {{ $project->serviceTypeLabel() }}</p>
                @if ($project->websiteCategoryLabel())
                    <a href="{{ route('pages.projects', array_filter(['category' => $project->website_category, 'status' => request('status')])) }}"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-600 hover:text-brand-700">
                        <i class='bx {{ $project->websiteCategoryIcon() }} text-sm' aria-hidden="true"></i>
                        {{ $project->websiteCategoryLabel() }}@if ($project->type) · {{ $project->type }}@endif
                    </a>
                @elseif (in_array('website', $project->serviceTypes(), true))
                    <a href="{{ route('pages.projects.edit', $project) }}"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 hover:underline">
                        <i class='bx bx-error-circle text-sm' aria-hidden="true"></i> Kategori belum diisi
                    </a>
                @endif
                <div class="mt-5">
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2"><span>Status pengerjaan</span><strong class="text-slate-700">{{ ['request' => 'Permintaan', 'in_progress' => 'Dalam Proses', 'completed' => 'Selesai'][$project->status] ?? $project->statusLabel() }}</strong></div>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs text-slate-400">
                    <span>Dibuat {{ $project->created_at->locale('id')->translatedFormat('d M Y') }}</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('pages.projects.edit', $project) }}" class="text-brand-600 hover:underline">Edit</a>
                        <a href="{{ route('pages.project-workspace', ['project' => $project->id]) }}" class="text-brand-600 hover:underline">Workspace</a>
                    </div>
                </div>
            </x-card>
        @empty
            <x-card class="md:col-span-2 2xl:col-span-3 py-10 text-center text-slate-500">Belum ada proyek.</x-card>
        @endforelse
    </div>

    <details class="mb-4">
        <summary class="cursor-pointer text-sm font-semibold text-slate-600 px-1 py-2">Tampilan tabel lengkap &amp; pengelolaan proyek</summary>
    <x-card padding="p-0" class="mt-2">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-slate-600 border-b border-slate-100">
                        <th class="px-6 py-4 font-semibold">Nama Proyek</th>
                        <th class="px-6 py-4 font-semibold">Klien</th>
                        <th class="px-6 py-4 font-semibold">Status</th>
                        <th class="px-6 py-4 font-semibold">Jenis Proyek</th>
                        <th class="px-6 py-4 font-semibold text-right">Dibuat</th>
                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($projects as $project)
                        <tr class="group relative hover:bg-slate-50 cursor-pointer transition">
                            <td class="px-6 py-4 font-semibold text-slate-700">
                                {{-- Link utama: "after:absolute after:inset-0" membuat seluruh baris bisa diklik --}}
                                <a href="{{ route('pages.projects.show', $project) }}"
                                    class="group-hover:text-brand-600 after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-inset focus-visible:after:ring-brand-500">
                                    {{ $project->name }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-slate-600">{{ $project->client_name }}</td>
                            <td class="px-6 py-4">
                                @php $projectStatusColor = ['request' => 'amber', 'in_progress' => 'blue', 'completed' => 'emerald'][$project->status] ?? 'slate'; @endphp
                                <x-badge :color="$projectStatusColor">{{ ['request' => 'Permintaan', 'in_progress' => 'Dalam Proses', 'completed' => 'Selesai'][$project->status] ?? $project->statusLabel() }}</x-badge>
                            </td>
                            <td class="px-6 py-4 text-slate-500">{{ $project->serviceTypeLabel() }}</td>
                            <td class="px-6 py-4 text-slate-500 font-mono text-right">
                                {{ $project->created_at->locale('id')->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-6 py-4">
                                {{-- "relative z-10" supaya tombol Edit/Delete berada di atas overlay link baris --}}
                                <div class="relative z-10 flex items-center justify-end gap-3 text-slate-600">
                                    <a href="{{ route('pages.projects.edit', $project) }}"
                                        class="inline-flex items-center justify-center min-h-11 min-w-11 hover:text-brand-600"
                                        title="Edit" aria-label="Edit project"><i class='bx bx-edit text-lg'></i></a>
                                    <form method="POST" action="{{ route('pages.projects.destroy', $project) }}"
                                        onsubmit="return confirm('Delete this project?')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center justify-center min-h-11 min-w-11 hover:text-red-700"
                                            title="Delete" aria-label="Delete project"><i
                                                class='bx bx-trash text-lg'></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-slate-600">Belum ada proyek.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
    </details>

    <div class="mt-4">{{ $projects->links() }}</div>
    @endif

@endsection
