@extends('layouts.app')
@section('title', 'Komentar Instagram · ' . $brand->name)

@section('content')
    <x-page-header :title="'Komentar Instagram · ' . $brand->name">
        <x-slot:subtitle>{{ '@' . ($brand->ig_connected_username ?? $brand->ig_user_id) }} · Balasan dikirim atas nama akun ini dan langsung terlihat publik.</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
            <a href="{{ route('instagram.comments', [$brand, 'media' => $selected['id'] ?? null, 'refresh' => 1]) }}"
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
        {{-- DAFTAR POSTINGAN --}}
        <x-card class="lg:col-span-1">
            <h2 class="font-semibold text-slate-800 mb-3">Postingan</h2>
            @if (empty($media))
                <p class="text-sm text-slate-500">Belum ada postingan.</p>
            @else
                <div class="space-y-1">
                    @foreach ($media as $item)
                        <a href="{{ route('instagram.comments', [$brand, 'media' => $item['id']]) }}"
                            class="flex items-start gap-3 p-2 rounded-xl transition {{ ($selected['id'] ?? null) === $item['id'] ? 'bg-brand-50 border border-brand-200' : 'hover:bg-slate-50 border border-transparent' }}">
                            @if ($item['image'])
                                <img src="{{ $item['image'] }}" alt="" class="w-10 h-10 rounded-lg object-cover shrink-0" referrerpolicy="no-referrer">
                            @else
                                <span class="w-10 h-10 rounded-lg bg-slate-100 flex items-center justify-center shrink-0"><i class='bx bx-video text-slate-400' aria-hidden="true"></i></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-sm text-slate-800 truncate">{{ $item['caption'] ?: '(tanpa caption)' }}</p>
                                <p class="text-xs text-slate-500">{{ $item['comments'] ?? 0 }} komentar</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>

        {{-- KOMENTAR --}}
        <x-card class="lg:col-span-2">
            @if (!$selected)
                <x-empty-state icon="bx-message-rounded" title="Pilih postingan" description="Pilih postingan di kiri untuk melihat komentarnya." />
            @else
                <div class="mb-4">
                    <p class="text-sm text-slate-800">{{ \Illuminate\Support\Str::limit($selected['caption'] ?: '(tanpa caption)', 160) }}</p>
                    @if ($selected['permalink'])
                        <a href="{{ $selected['permalink'] }}" target="_blank" rel="noopener" class="text-xs text-brand-600 hover:underline">Buka di Instagram</a>
                    @endif
                </div>

                @if (empty($comments))
                    <x-empty-state icon="bx-message-rounded" title="Belum ada komentar" description="Postingan ini belum punya komentar." />
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($comments as $comment)
                            <div class="py-4"
                                x-data="{
                                    open: false, busy: false, message: '', error: '',
                                    async suggest() {
                                        this.busy = true; this.error = '';
                                        try {
                                            const res = await fetch(@js(route('instagram.comments.suggest', $brand)), {
                                                method: 'POST',
                                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                                                body: JSON.stringify({ text: @js($comment['text'] ?? ''), username: @js($comment['username'] ?? ''), caption: @js($selected['caption'] ?? '') }),
                                            });
                                            const data = await res.json();
                                            if (res.ok) { this.message = data.reply; } else { this.error = data.message || 'Saran gagal dibuat.'; }
                                        } catch (e) { this.error = 'Saran gagal dibuat.'; }
                                        this.busy = false;
                                    }
                                }">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm">
                                            <span class="font-semibold text-slate-800">{{ '@' . ($comment['username'] ?? '-') }}</span>
                                            <span class="text-xs text-slate-500">· {{ isset($comment['timestamp']) ? \App\Support\LocalTime::format($comment['timestamp']) : '' }}</span>
                                            @if (!empty($comment['hidden']))
                                                <x-badge color="amber" class="ml-1">Disembunyikan</x-badge>
                                            @endif
                                        </p>
                                        <p class="text-sm text-slate-700 mt-0.5 whitespace-pre-line">{{ $comment['text'] ?? '' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0 text-xs">
                                        <button type="button" class="font-semibold text-brand-700 hover:underline" @click="open = !open">Balas</button>
                                        <form method="POST" action="{{ route('instagram.comments.hide', $brand) }}">
                                            @csrf
                                            <input type="hidden" name="comment_id" value="{{ $comment['id'] }}">
                                            <input type="hidden" name="media_id" value="{{ $selected['id'] }}">
                                            <input type="hidden" name="hide" value="{{ !empty($comment['hidden']) ? 0 : 1 }}">
                                            <button type="submit" class="font-semibold text-slate-600 hover:underline">{{ !empty($comment['hidden']) ? 'Tampilkan' : 'Sembunyikan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('instagram.comments.destroy', $brand) }}" onsubmit="return confirm('Hapus komentar ini dari Instagram? Tidak bisa dibatalkan.')">
                                            @csrf
                                            <input type="hidden" name="comment_id" value="{{ $comment['id'] }}">
                                            <input type="hidden" name="media_id" value="{{ $selected['id'] }}">
                                            <button type="submit" class="font-semibold text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </div>

                                @foreach ($comment['replies']['data'] ?? [] as $reply)
                                    <div class="mt-2 ml-6 pl-3 border-l-2 border-slate-100">
                                        <p class="text-sm"><span class="font-semibold text-slate-800">{{ '@' . ($reply['username'] ?? '-') }}</span>
                                            <span class="text-xs text-slate-500">· {{ isset($reply['timestamp']) ? \App\Support\LocalTime::format($reply['timestamp']) : '' }}</span></p>
                                        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $reply['text'] ?? '' }}</p>
                                    </div>
                                @endforeach

                                <form x-show="open" x-cloak method="POST" action="{{ route('instagram.comments.reply', $brand) }}" class="mt-3 ml-6 space-y-2">
                                    @csrf
                                    <input type="hidden" name="comment_id" value="{{ $comment['id'] }}">
                                    <input type="hidden" name="media_id" value="{{ $selected['id'] }}">
                                    <textarea name="message" x-model="message" rows="2" maxlength="2200" required placeholder="Tulis balasan..."
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                                    <p x-show="error" x-text="error" class="text-xs text-red-600"></p>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" @click="suggest()" :disabled="busy"
                                            class="inline-flex items-center gap-1 min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                                            <i class='bx bx-bulb' aria-hidden="true"></i> <span x-text="busy ? 'Membuat saran...' : 'Saran balasan (Claude)'">Saran balasan (Claude)</span>
                                        </button>
                                        <button type="submit" class="inline-flex items-center gap-1 min-h-9 px-3 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700">
                                            <i class='bx bx-send' aria-hidden="true"></i> Kirim balasan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
