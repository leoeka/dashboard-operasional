@php
    $awaiting = \App\Models\FinanceReminderLog::where('approval_status', 'awaiting')->where('status', '!=', 'sent')->count();
    $unread = \App\Models\OpsAlert::whereNull('read_at')->count();
    $tabs = [
        ['renewal.index', 'Jatuh tempo', 'bx-calendar', null, ['renewal.index']],
        ['renewal.approvals.index', 'Persetujuan email', 'bx-envelope', $awaiting, ['renewal.approvals.*']],
        ['renewal.cases.index', 'Pipeline', 'bx-git-branch', null, ['renewal.cases.*']],
        ['renewal.websites.index', 'Website klien', 'bx-globe', null, ['renewal.websites.*']],
        ['renewal.maintenance', 'Maintenance', 'bx-wrench', null, ['renewal.maintenance', 'renewal.maintenance.*']],
        ['renewal.uptime', 'Uptime & SSL', 'bx-pulse', null, ['renewal.uptime']],
        ['renewal.alerts', 'Notifikasi', 'bx-bell', $unread, ['renewal.alerts', 'renewal.alerts.*']],
    ];
@endphp
<nav class="mb-6 -mx-1 flex gap-1 overflow-x-auto pb-1" aria-label="Menu Renewal & Maintenance">
    @foreach ($tabs as [$route, $label, $icon, $count, $patterns])
        @php($active = request()->routeIs(...$patterns))
        <a href="{{ route($route) }}"
            class="shrink-0 inline-flex items-center gap-2 min-h-10 px-3.5 rounded-xl text-sm font-semibold transition {{ $active ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <i class='bx {{ $icon }}' aria-hidden="true"></i> {{ $label }}
            @if ($count)
                <span class="rounded-full px-1.5 text-[11px] {{ $active ? 'bg-white/25' : 'bg-amber-100 text-amber-700' }}">{{ $count }}</span>
            @endif
        </a>
    @endforeach
</nav>
