@props(['padding' => 'p-6'])

<div {{ $attributes->merge(['class' => "ui-card bg-white border border-slate-200 rounded-2xl {$padding}"]) }}>
    {{ $slot }}
</div>