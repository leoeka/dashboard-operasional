{{-- Satu baris tab untuk semua urusan keuangan: halaman Finance dan halaman perpanjangan memakai tab yang sama. --}}
@php
    $awaitingEmails = \App\Models\FinanceReminderLog::where('approval_status', \App\Models\FinanceReminderLog::AWAITING_APPROVAL)
        ->where('status', '!=', \App\Models\FinanceReminderLog::SENT)->count();
    $financeTab = request()->routeIs('pages.finance') ? (in_array(request('tab'), ['subscriptions', 'invoices', 'reminders'], true) ? request('tab') : 'overview') : null;
    $financeTabs = [
        ['Ringkasan', 'bx-grid-alt', route('pages.finance'), $financeTab === 'overview', null],
        ['Langganan', 'bx-repost', route('pages.finance', ['tab' => 'subscriptions']), $financeTab === 'subscriptions', null],
        ['Invoice', 'bx-receipt', route('pages.finance', ['tab' => 'invoices']), $financeTab === 'invoices', null],
        ['Jatuh tempo', 'bx-calendar', route('renewal.index'), request()->routeIs('renewal.index'), null],
        ['Email pengingat', 'bx-envelope', route('renewal.approvals.index'), request()->routeIs('renewal.approvals.*') || $financeTab === 'reminders', $awaitingEmails],
        ['Pipeline perpanjangan', 'bx-git-branch', route('renewal.cases.index'), request()->routeIs('renewal.cases.*'), null],
    ];
@endphp
<div class="mb-4 overflow-x-auto">
    <nav class="inline-flex gap-1 bg-slate-100 p-1 rounded-xl" aria-label="Menu Finance">
        @foreach ($financeTabs as [$label, $icon, $url, $active, $count])
            <a href="{{ $url }}" @if ($active) aria-current="page" @endif
                class="min-h-11 text-sm px-4 py-2 rounded-md whitespace-nowrap transition inline-flex items-center gap-2 {{ $active ? 'bg-white text-slate-800 shadow-sm font-semibold' : 'text-slate-600 hover:text-slate-800' }}">
                <i class='bx {{ $icon }}' aria-hidden="true"></i> {{ $label }}
                @if ($count)
                    <span class="rounded-full bg-amber-100 text-amber-700 px-1.5 text-[11px] font-semibold">{{ $count }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>
