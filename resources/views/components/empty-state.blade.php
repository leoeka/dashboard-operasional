@props(['icon' => 'bx-inbox', 'title' => 'Belum ada data', 'description' => ''])

<div class="flex flex-col items-center text-center py-10 px-6">
    <div class="ui-empty-icon w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mb-4">
        <i class='bx {{ $icon }} text-2xl'></i>
    </div>
    <p class="font-semibold text-slate-700 mb-1">{{ $title }}</p>
    @if ($description)
        <p class="text-sm text-slate-600 max-w-md">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>