@props(['title'])

<div class="flex flex-wrap items-start justify-between gap-3 mb-6">
    <div class="min-w-0">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $title }}</h1>
        @isset($subtitle)
            <p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
        @endisset
    </div>

    @isset($actions)
        <div class="flex flex-wrap gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</div>