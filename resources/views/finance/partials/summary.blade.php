@php
    $cards = [
        ['Total Pemasukan Diterima (Lunas)', 'Rp ' . number_format($summary['paid_revenue'], 0, ',', '.'), 'Dana sudah masuk ke rekening perusahaan', 'bx-check-circle', 'text-slate-900', 'bg-emerald-50 text-emerald-600'],
        ['Breakdown Pemasukan per Layanan', null, 'SEO dan pembuatan web', 'bx-pie-chart-alt-2', 'text-slate-900', 'bg-brand-50 text-brand-600'],
        ['Menunggu Pelunasan (DP / Invoice Aktif)', 'Rp ' . number_format($summary['pending_amount'], 0, ',', '.'), 'Tagihan belum lunas', 'bx-hourglass', 'text-slate-900', 'bg-amber-50 text-amber-600'],
    ];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    @foreach ($cards as [$label, $value, $meta, $icon, $valueClass, $iconClass])
        <x-card padding="p-5" class="{{ $loop->first ? 'border-emerald-200' : ($loop->last ? 'border-amber-200' : '') }}">
            <div class="flex items-start justify-between gap-2 mb-2">
                <p class="text-xs text-slate-500 leading-tight">{{ $label }}</p>
                <span class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 {{ $iconClass }}">
                    <i class='bx {{ $icon }}'></i>
                </span>
            </div>
            @if ($loop->first || $loop->last)
                <p class="font-bold {{ $valueClass }} text-2xl leading-tight break-words font-mono">{{ $value }}</p>
                <p class="text-xs text-slate-500 mt-2">{{ $meta }}</p>
            @elseif ($loop->iteration === 2)
                <div class="mt-3 space-y-2 text-xs">
                    <p class="flex items-center justify-between gap-3"><span class="text-slate-500"><i class='bx bxs-circle text-purple-500 mr-1'></i>Jasa SEO</span><strong class="text-slate-800">Rp {{ number_format($summary['seo_revenue'], 0, ',', '.') }}</strong></p>
                    <p class="flex items-center justify-between gap-3"><span class="text-slate-500"><i class='bx bxs-circle text-sky-500 mr-1'></i>Pembuatan Web</span><strong class="text-slate-800">Rp {{ number_format($summary['web_revenue'], 0, ',', '.') }}</strong></p>
                </div>
            @endif
            <p class="sr-only">Total Klien {{ $summary['total_clients'] }} klien terdaftar; {{ $summary['active_subscriptions'] }} langganan aktif; {{ $summary['upcoming_renewals'] }} perpanjangan dalam 30 hari.</p>
        </x-card>
    @endforeach
</div>
