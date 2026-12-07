<x-card class="border-slate-200 shadow-sm">
    <div class="flex items-start gap-3 mb-4">
        <span class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-700 flex items-center justify-center shrink-0">
            <i class='bx bx-shield-quarter text-xl' aria-hidden="true"></i>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Klien & Proyek</p>
            <p class="font-bold text-slate-900 text-base break-words mt-0.5">{{ $project->name }}</p>
            <p class="text-sm text-slate-600 break-words">{{ $project->client_name ?? '-' }}</p>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            @php $projectStatusColor = ['request' => 'amber', 'in_progress' => 'blue', 'completed' => 'emerald'][$project->status] ?? 'slate'; @endphp
            <x-badge :color="$projectStatusColor">{{ $project->statusLabel() }}</x-badge>
        </div>
    </div>

    <div class="space-y-4 text-sm">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Kategori Website</p>
            <p class="font-semibold text-slate-700">{{ $project->websiteCategoryLabel() ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Jenis Website</p>
            <p class="font-semibold text-slate-700">{{ $project->type ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tanggal Dibuat</p>
            <p class="font-semibold text-slate-700 font-mono">{{ $project->created_at->locale('id')->translatedFormat('d M Y') }}
            </p>
        </div>
    </div>
</x-card>
