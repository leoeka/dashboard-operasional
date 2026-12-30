@extends('layouts.app')
@section('title', 'Notifikasi Tim')

@section('content')
    <x-page-header title="Website & Maintenance">
        <x-slot:subtitle>Reminder renewal internal, email yang menunggu persetujuan, website down, SSL, dan maintenance terlambat.</x-slot:subtitle>
        <x-slot:actions>
            <form method="POST" action="{{ route('renewal.alerts.read') }}">@csrf
                <button class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">Tandai semua dibaca</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')
    @include('renewal._nav')

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('renewal.alerts') }}" class="min-h-10 px-3 inline-flex items-center rounded-xl text-sm font-semibold {{ request('show') !== 'all' ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Belum dibaca</a>
        <a href="{{ route('renewal.alerts', ['show' => 'all']) }}" class="min-h-10 px-3 inline-flex items-center rounded-xl text-sm font-semibold {{ request('show') === 'all' ? 'bg-slate-800 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Semua</a>
    </div>

    @if ($alerts->isEmpty())
        <x-card><x-empty-state icon="bx-bell" title="Tidak ada notifikasi" /></x-card>
    @else
        <div class="space-y-2">
            @foreach ($alerts as $alert)
                <x-card padding="p-4" class="flex items-start gap-3 {{ $alert->read_at ? 'opacity-60' : '' }}">
                    <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0 {{ ['red' => 'bg-red-500', 'amber' => 'bg-amber-500', 'blue' => 'bg-blue-500'][$alert->levelColor()] }}"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900">@if ($alert->url)<a href="{{ $alert->url }}" class="hover:underline">{{ $alert->title }}</a>@else{{ $alert->title }}@endif</p>
                        @if ($alert->message)<p class="text-sm text-slate-600">{{ $alert->message }}</p>@endif
                        <p class="text-xs text-slate-400 mt-0.5">{{ \App\Support\LocalTime::format($alert->created_at) }}{{ $alert->emailed_at ? ' · diemail ke tim' : '' }}</p>
                    </div>
                    @unless ($alert->read_at)
                        <form method="POST" action="{{ route('renewal.alerts.read') }}">@csrf
                            <input type="hidden" name="id" value="{{ $alert->id }}">
                            <button class="text-xs font-semibold text-brand-600 shrink-0">Dibaca</button>
                        </form>
                    @endunless
                </x-card>
            @endforeach
        </div>
        <div class="mt-4">{{ $alerts->links() }}</div>
    @endif
@endsection
