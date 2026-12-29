@php
    $crossOptions = app(\App\Services\Social\CrosspostManager::class)->options($brand, $draft);
    $tiktokLabels = ['PUBLIC_TO_EVERYONE' => 'Publik', 'MUTUAL_FOLLOW_FRIENDS' => 'Teman (saling follow)', 'FOLLOWER_OF_CREATOR' => 'Follower', 'SELF_ONLY' => 'Hanya saya (privat)'];
@endphp
<div>
    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">3. Bagikan juga ke</p>
    @if ($draft->format === 'story')
        <p class="text-xs text-slate-500">Story hanya diposting ke Instagram.</p>
    @elseif ($crossOptions === [])
        <p class="text-xs text-slate-500">Belum ada kanal lain yang terhubung. <a href="{{ route('instagram.channels', $brand) }}" class="font-semibold text-brand-600">Hubungkan Facebook, Threads, TikTok, atau YouTube</a>.</p>
    @else
        <div class="space-y-2">
            @foreach ($crossOptions as $option)
                @php($acc = $option['account'])
                <div class="rounded-xl border border-slate-200 p-2.5" x-data="{ on: {{ old('crosspost.' . $acc->platform, $acc->default_enabled ? '1' : '') ? 'true' : 'false' }} }">
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="crosspost[{{ $acc->platform }}]" value="1" x-model="on" class="mt-0.5 rounded border-slate-300">
                        <span><b>{{ $acc->label() }}</b> <span class="text-slate-500">{{ $acc->account_name }}</span>
                            @if ($option['note'])<span class="block text-xs text-slate-500">{{ $option['note'] }}</span>@endif
                        </span>
                    </label>
                    @if ($acc->platform === 'tiktok')
                        @php($tiktokOptions = $acc->meta['privacy_level_options'] ?? array_keys($tiktokLabels))
                        <div x-show="on" x-cloak class="mt-2 space-y-1.5 pl-6">
                            <select name="tiktok_privacy" class="w-full min-h-9 rounded-lg border border-slate-300 px-2 text-xs" :required="on">
                                <option value="">Pilih siapa yang bisa melihat…</option>
                                @foreach ($tiktokOptions as $level)
                                    <option value="{{ $level }}" @selected(old('tiktok_privacy') === $level)>{{ $tiktokLabels[$level] ?? $level }}</option>
                                @endforeach
                            </select>
                            <label class="flex items-start gap-2 text-xs text-slate-600">
                                <input type="hidden" name="tiktok_promote_own" value="0">
                                <input type="checkbox" name="tiktok_promote_own" value="1" @checked(old('tiktok_promote_own', '1')) class="mt-0.5 rounded border-slate-300">
                                Konten ini mempromosikan bisnis sendiri (label wajib TikTok)
                            </label>
                            <p class="text-[11px] text-slate-500">Dengan memposting, Anda menyetujui Music Usage Confirmation TikTok.</p>
                        </div>
                    @elseif ($acc->platform === 'youtube')
                        <div x-show="on" x-cloak class="mt-2 pl-6">
                            <select name="youtube_privacy" class="w-full min-h-9 rounded-lg border border-slate-300 px-2 text-xs">
                                @foreach (['public' => 'Publik', 'unlisted' => 'Tidak publik (hanya yang punya link)', 'private' => 'Privat'] as $value => $text)
                                    <option value="{{ $value }}" @selected(old('youtube_privacy', 'public') === $value)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 mt-1.5">Diposting otomatis setelah Instagram tayang. Format yang tidak didukung platform dilewati.</p>
    @endif
</div>
