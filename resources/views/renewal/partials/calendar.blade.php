@php
    $start = $month->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $end = $month->endOfMonth()->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $today = now(config('finance.timezone'))->toDateString();
@endphp
<x-card padding="p-5">
    <div class="flex items-center justify-between mb-4">
        <a href="{{ request()->fullUrlWithQuery(['month' => $month->subMonth()->format('Y-m')]) }}" class="min-h-10 w-10 inline-flex items-center justify-center rounded-xl border border-slate-300 hover:bg-slate-50" aria-label="Bulan sebelumnya"><i class='bx bx-chevron-left text-xl'></i></a>
        <p class="font-semibold text-slate-900">{{ $month->locale('id')->translatedFormat('F Y') }}</p>
        <a href="{{ request()->fullUrlWithQuery(['month' => $month->addMonth()->format('Y-m')]) }}" class="min-h-10 w-10 inline-flex items-center justify-center rounded-xl border border-slate-300 hover:bg-slate-50" aria-label="Bulan berikutnya"><i class='bx bx-chevron-right text-xl'></i></a>
    </div>
    <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-slate-500 mb-1">
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)
            <div>{{ $d }}</div>
        @endforeach
    </div>
    <div class="grid grid-cols-7 gap-1">
        @for ($day = $start; $day->lte($end); $day = $day->addDay())
            @php($key = $day->toDateString())
            @php($items = $calendar[$key] ?? [])
            <div class="min-h-24 rounded-lg border p-1.5 text-left {{ $day->month !== $month->month ? 'bg-slate-50 border-slate-100 text-slate-300' : 'border-slate-200' }} {{ $key === $today ? 'ring-2 ring-brand-400' : '' }}">
                <p class="text-xs font-semibold {{ $day->month !== $month->month ? '' : 'text-slate-500' }}">{{ $day->day }}</p>
                @foreach (array_slice($items, 0, 3) as $s)
                    <p class="mt-1 truncate rounded bg-amber-50 px-1 text-[11px] text-amber-800" title="{{ $s->client?->company_name }} · {{ $s->name }}">
                        {{ $labels[$s->service_type] ?? $s->service_type }} · {{ $s->website?->domain ?? $s->client?->company_name }}
                    </p>
                @endforeach
                @if (count($items) > 3)
                    <p class="mt-1 text-[11px] text-slate-500">+{{ count($items) - 3 }} lagi</p>
                @endif
            </div>
        @endfor
    </div>
    <p class="mt-3 text-xs text-slate-500">Menampilkan tanggal jatuh tempo berikutnya dari layanan aktif (zona waktu WITA).</p>
</x-card>
