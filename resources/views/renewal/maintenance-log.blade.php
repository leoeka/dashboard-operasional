@extends('layouts.app')
@section('title', $log->title)

@php($input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500')

@section('content')
    <x-page-header :title="$log->title">
        <x-slot:subtitle>{{ $log->website?->domain }} · {{ $log->typeLabel() }}{{ $log->due_on ? ' · jatuh tempo ' . $log->due_on->locale('id')->translatedFormat('j F Y') : '' }}{{ $log->task ? ' · dari jadwal ' . $log->task->frequencyLabel() : '' }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('renewal.maintenance') }}" class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-4">
            <x-card padding="p-5" class="space-y-3 text-sm">
                <div class="flex items-center gap-2">
                    <x-badge :color="$log->isOverdue() ? 'red' : $log->statusColor()">{{ $log->statusLabel() }}</x-badge>
                    @if ($log->isOverdue())<span class="text-red-600 font-semibold">Terlambat</span>@endif
                    @if ($log->done_at)<span class="text-slate-500">Selesai {{ \App\Support\LocalTime::format($log->done_at) }}</span>@endif
                </div>
                @if ($log->description)<div><p class="text-xs font-semibold text-slate-500">Yang dikerjakan</p><p class="text-slate-800 whitespace-pre-line">{{ $log->description }}</p></div>@endif
                @if ($log->result)<div><p class="text-xs font-semibold text-slate-500">Hasil</p><p class="text-slate-800 whitespace-pre-line">{{ $log->result }}</p></div>@endif
                @if ($log->attachment_path)<a href="{{ route('renewal.maintenance.attachment', $log) }}" target="_blank" class="inline-block font-semibold text-brand-600"><i class='bx bx-paperclip'></i> Lampiran</a>@endif
            </x-card>

            <x-card padding="p-5">
                <p class="font-semibold text-slate-900">Riwayat status</p>
                <ol class="mt-3 space-y-3">
                    @foreach ($log->events as $event)
                        <li class="text-sm">
                            <p class="text-slate-800">
                                @if ($event->from_status && $event->from_status !== $event->to_status)
                                    {{ config('renewal.maintenance_statuses.' . $event->from_status . '.label') }} → <b>{{ config('renewal.maintenance_statuses.' . $event->to_status . '.label') }}</b>
                                @else
                                    <b>{{ config('renewal.maintenance_statuses.' . $event->to_status . '.label') }}</b>
                                @endif
                            </p>
                            @if ($event->note)<p class="text-slate-600">{{ $event->note }}</p>@endif
                            <p class="text-xs text-slate-400">{{ \App\Support\LocalTime::format($event->created_at) }} · {{ $event->user?->name ?? 'sistem' }}</p>
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

        <form method="POST" action="{{ route('renewal.maintenance.update', $log) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <x-card padding="p-5" class="space-y-3">
                <p class="font-semibold text-slate-900">Perbarui</p>
                <select name="status" class="{{ $input }}">
                    @foreach (config('renewal.maintenance_statuses') as $key => $s)
                        <option value="{{ $key }}" @selected(old('status', $log->status) === $key)>{{ $s['label'] }}</option>
                    @endforeach
                </select>
                <select name="assignee_id" class="{{ $input }}">
                    <option value="">PIC: belum ditentukan</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((string) old('assignee_id', $log->assignee_id) === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <textarea name="note" rows="2" placeholder="Catatan perubahan (wajib bila status berubah)" class="{{ $input }}">{{ old('note') }}</textarea>
                <textarea name="result" rows="3" placeholder="Hasil pekerjaan" class="{{ $input }}">{{ old('result', $log->result) }}</textarea>
                <input type="file" name="attachment" class="block w-full text-sm">
                <button class="w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">Simpan</button>
                <p class="text-xs text-slate-500">Update CMS/plugin di website produksi hanya dilakukan setelah backup dan persetujuan; sistem ini mencatat, tidak menjalankan update.</p>
            </x-card>
        </form>
    </div>
@endsection
