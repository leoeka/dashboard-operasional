@extends('layouts.app')
@section('title', 'DM Instagram · ' . $brand->name)

@section('content')
    <x-page-header :title="'DM Instagram · ' . $brand->name">
        <x-slot:subtitle>{{ '@' . ($brand->ig_connected_username ?? $brand->ig_user_id) }} · Balasan hanya bisa dikirim dalam 24 jam sejak pesan terakhir pelanggan.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
            <a href="{{ route('instagram.messages', [$brand, 'c' => $selected['id'] ?? null]) }}"
                class="inline-flex items-center gap-2 min-h-11 px-4 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                <i class='bx bx-refresh' aria-hidden="true"></i> Muat ulang
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($error)
        <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">{{ $error }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-card class="lg:col-span-1">
            <h2 class="font-semibold text-slate-800 mb-3">Percakapan</h2>
            @if (empty($conversations))
                <p class="text-sm text-slate-500">Belum ada percakapan.</p>
            @else
                <div class="space-y-1">
                    @foreach ($conversations as $conversation)
                        <a href="{{ route('instagram.messages', [$brand, 'c' => $conversation['id']]) }}"
                            class="block p-2 rounded-xl transition {{ ($selected['id'] ?? null) === $conversation['id'] ? 'bg-brand-50 border border-brand-200' : 'hover:bg-slate-50 border border-transparent' }}">
                            <p class="text-sm font-semibold text-slate-800">{{ '@' . $conversation['username'] }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $conversation['last_message'] ?: '(lampiran)' }}</p>
                            @if ($conversation['updated_time'])
                                <p class="text-[11px] text-slate-400">{{ \App\Support\LocalTime::format($conversation['updated_time']) }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card class="lg:col-span-2">
            @if (!$selected)
                <x-empty-state icon="bx-message-rounded-dots" title="Pilih percakapan" description="Pilih percakapan di kiri untuk membaca dan membalas." />
            @else
                <h2 class="font-semibold text-slate-800 mb-3">{{ '@' . $selected['username'] }}</h2>

                <div class="space-y-2 max-h-[28rem] overflow-y-auto pr-1 mb-4">
                    @forelse ($messages as $message)
                        <div class="flex {{ $message['from_brand'] ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[80%] rounded-2xl px-3 py-2 text-sm {{ $message['from_brand'] ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-800' }}">
                                <p class="whitespace-pre-line">{{ $message['text'] !== '' ? $message['text'] : '(lampiran)' }}</p>
                                @if ($message['created_time'])
                                    <p class="text-[11px] mt-1 {{ $message['from_brand'] ? 'text-white/70' : 'text-slate-500' }}">{{ \App\Support\LocalTime::format($message['created_time']) }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada pesan yang bisa ditampilkan.</p>
                    @endforelse
                </div>

                @if (!($selected['window_open'] ?? false))
                    <div class="mb-3 px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                        Pesan terakhir pelanggan sudah lebih dari 24 jam, jadi Instagram kemungkinan menolak balasan dari sini. Balas lewat aplikasi Instagram.
                    </div>
                @endif

                @php
                    $customerText = collect($messages)->where('from_brand', false)->take(-5)->pluck('text')->filter()->implode("\n");
                @endphp
                <form method="POST" action="{{ route('instagram.messages.send', $brand) }}" class="space-y-2"
                    x-data="{
                        busy: false, message: @js(old('message', '')), error: '',
                        async suggest() {
                            this.busy = true; this.error = '';
                            try {
                                const res = await fetch(@js(route('instagram.messages.suggest', $brand)), {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                                    body: JSON.stringify({ text: @js($customerText !== '' ? $customerText : '(pelanggan mengirim lampiran)'), username: @js($selected['username']) }),
                                });
                                const data = await res.json();
                                if (res.ok) { this.message = data.reply; } else { this.error = data.message || 'Saran gagal dibuat.'; }
                            } catch (e) { this.error = 'Saran gagal dibuat.'; }
                            this.busy = false;
                        }
                    }">
                    @csrf
                    <input type="hidden" name="conversation_id" value="{{ $selected['id'] }}">
                    <input type="hidden" name="recipient_id" value="{{ $selected['recipient_id'] }}">
                    <textarea name="message" x-model="message" rows="3" maxlength="1000" required placeholder="Tulis balasan..."
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('message') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <p x-show="error" x-text="error" class="text-xs text-red-600"></p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="suggest()" :disabled="busy"
                            class="inline-flex items-center gap-1 min-h-10 px-3 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                            <i class='bx bx-bulb' aria-hidden="true"></i> <span x-text="busy ? 'Membuat saran...' : 'Saran balasan (Claude)'">Saran balasan (Claude)</span>
                        </button>
                        <button type="submit" @disabled(blank($selected['recipient_id']))
                            class="inline-flex items-center gap-1 min-h-10 px-4 rounded-lg bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">
                            <i class='bx bx-send' aria-hidden="true"></i> Kirim
                        </button>
                    </div>
                </form>
            @endif
        </x-card>
    </div>
@endsection
