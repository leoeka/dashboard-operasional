@extends('layouts.app')
@section('title', 'Draf Konten · ' . $brand->name)

@php
    $tz = config('finance.timezone', 'Asia/Makassar');
    $criteria = [['clear', 'Jelas'], ['specific', 'Spesifik'], ['curiosity', 'Bikin penasaran'], ['relevant', 'Relevan'], ['short', 'Pendek']];
@endphp

@section('content')
    <x-page-header :title="$draft->topic ?: 'Draf konten'">
        <x-slot:subtitle>{{ $brand->name }} &middot; {{ $draft->formatLabel() }}{{ $draft->goal ? ' · ' . (\App\Models\InstagramContentDraft::GOALS[$draft->goal] ?? $draft->goal) : '' }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    <script>
        // Editor draf: pilihan hook, skor hook, dan cek caption (Claude) lewat fetch JSON.
        function draftEditor(config) {
            return {
                hook: config.hook, copied: '',
                scores: config.scores, scoring: false, scoreError: '',
                check: null, checking: false, checkError: '',
                captionLength: config.captionLength,
                scoreFor(text) {
                    return (this.scores && this.scores.items || []).find(item => item.hook === text) || null;
                },
                isBest(text) {
                    const items = (this.scores && this.scores.items) || [];
                    return items.length > 1 && items[this.scores.best] && items[this.scores.best].hook === text;
                },
                missing(text, labels) {
                    const s = this.scoreFor(text);
                    return s ? labels.filter(([key]) => !s.checks[key]).map(([, label]) => label) : [];
                },
                grow(el) {
                    el.style.height = 'auto';
                    el.style.height = (el.scrollHeight + 2) + 'px';
                },
                async post(url, body) {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                        body: JSON.stringify(body || {}),
                    });
                    return { ok: res.ok, data: await res.json().catch(() => ({})) };
                },
                async scoreHooks() {
                    this.scoring = true; this.scoreError = '';
                    try {
                        const { ok, data } = await this.post(config.scoreUrl);
                        if (ok) { this.scores = data; } else { this.scoreError = data.message || 'Skor hook gagal dibuat.'; }
                    } catch (e) { this.scoreError = 'Skor hook gagal dibuat.'; }
                    this.scoring = false;
                },
                async checkCaption() {
                    this.checking = true; this.checkError = ''; this.check = null;
                    try {
                        const { ok, data } = await this.post(config.captionUrl, { caption: this.$refs.caption.value, hashtags: this.$refs.hashtags.value });
                        if (ok) { this.check = data; }
                        else { this.checkError = data.message || 'Cek caption gagal.'; if (data.rules) { this.check = { rules: data.rules, issues: [], improved: '' }; } }
                    } catch (e) { this.checkError = 'Cek caption gagal.'; }
                    this.checking = false;
                },
                useImprovedCaption() {
                    this.$refs.caption.value = this.check.improved;
                    this.captionLength = this.check.improved.length;
                    this.$nextTick(() => this.grow(this.$refs.caption));
                    this.check = null;
                },
            };
        }
    </script>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">

        {{-- ═══ KOLOM KANAN: status & posting (di HP tampil paling atas) ═══ --}}
        <aside class="xl:col-span-1 xl:order-2 space-y-4 xl:sticky xl:top-24">

            {{-- Status --}}
            <x-card>
                <h2 class="font-semibold text-slate-800 mb-4">Status</h2>
                @php
                    $approved = $draft->isApproved();
                    $live = $draft->isPublished();
                    $queued = $draft->isScheduled() || $draft->isPublishing();
                    $steps = [
                        ['Disunting', 'Hook, naskah, dan caption siap', true],
                        ['Disetujui', $approved ? 'oleh ' . ($draft->approver?->name ?? '-') . ' · ' . \App\Support\LocalTime::format($draft->approved_at) : 'Menunggu persetujuan', $approved],
                        ['Tayang', $live ? \App\Support\LocalTime::format($draft->published_at) : ($draft->isScheduled() ? 'Terjadwal ' . \App\Support\LocalTime::format($draft->scheduled_at) : ($draft->isPublishing() ? 'Sedang diposting' : 'Belum diposting')), $live],
                    ];
                @endphp
                <ol class="space-y-3">
                    @foreach ($steps as $i => [$title, $detail, $done])
                        <li class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0
                                {{ $done ? 'bg-emerald-600 text-white' : ($i === 2 && $queued ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500') }}">
                                @if ($done) <i class='bx bx-check text-base' aria-hidden="true"></i> @else {{ $i + 1 }} @endif
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800">{{ $title }}</p>
                                <p class="text-xs text-slate-500 break-words">{{ $detail }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                @unless ($approved)
                    <form method="POST" action="{{ route('instagram.drafts.approve', [$brand, $draft]) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-xl bg-emerald-600 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            <i class='bx bx-check' aria-hidden="true"></i> Setujui konten
                        </button>
                    </form>
                    <p class="text-xs text-slate-500 mt-2">Status: <x-badge color="amber">Draf, belum disetujui</x-badge></p>
                @endunless
            </x-card>

            {{-- Posting ke Instagram --}}
            <x-card>
                <h2 class="font-semibold text-slate-800 mb-3">Posting ke Instagram</h2>

                @if (!$brand->isConnected())
                    <p class="text-sm text-slate-500 leading-relaxed">Hubungkan akun Instagram brand ini di halaman studio supaya konten bisa diposting langsung dari sini.</p>
                @elseif ($draft->isPublished())
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
                        <p class="font-semibold">Sudah tayang</p>
                        <p class="text-xs mt-0.5">{{ $brand->ig_connected_username ? '@' . $brand->ig_connected_username . ' · ' : '' }}{{ \App\Support\LocalTime::format($draft->published_at) }}</p>
                        @if ($draft->ig_permalink)
                            <a href="{{ $draft->ig_permalink }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-2 text-xs font-semibold underline">Lihat postingan <i class='bx bx-link-external' aria-hidden="true"></i></a>
                        @endif
                    </div>
                @elseif ($draft->isScheduled())
                    <div class="rounded-xl bg-violet-50 border border-violet-200 p-3 text-sm text-violet-800">
                        <p class="font-semibold">Terjadwal</p>
                        <p class="text-xs mt-0.5">{{ \App\Support\LocalTime::format($draft->scheduled_at) }} · {{ count($draft->media_paths ?? []) }} file</p>
                        <p class="text-xs mt-1">Sistem memposting otomatis pada jam tersebut.</p>
                        <form method="POST" action="{{ route('instagram.drafts.publish.cancel', [$brand, $draft]) }}" onsubmit="return confirm('Batalkan jadwal posting ini?')" class="mt-2">
                            @csrf
                            <button type="submit" class="inline-flex items-center min-h-9 px-3 rounded-lg border border-violet-300 bg-white text-xs font-semibold text-violet-700 hover:bg-violet-100">Batalkan jadwal</button>
                        </form>
                    </div>
                @elseif ($draft->isPublishing())
                    <meta http-equiv="refresh" content="15">
                    <div class="rounded-xl bg-blue-50 border border-blue-200 p-3 text-sm text-blue-800">
                        <p class="font-semibold flex items-center gap-2"><i class='bx bx-loader-alt bx-spin' aria-hidden="true"></i> Sedang diposting</p>
                        <p class="text-xs mt-1">{{ $draft->publish_status === 'processing' ? 'Instagram sedang memproses media. ' : '' }}Halaman memuat ulang otomatis setiap 15 detik. Pastikan <code>php artisan queue:work</code> berjalan.</p>
                    </div>
                @elseif (!$draft->isApproved())
                    <p class="text-sm text-slate-500 leading-relaxed">Setujui konten dulu, lalu unggah gambar atau video untuk diposting.</p>
                @else
                    @if ($draft->publish_status === 'failed')
                        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-sm text-red-700">
                            <p class="font-semibold">Posting gagal</p>
                            <p class="text-xs mt-0.5 break-words">{{ $draft->publish_error }}</p>
                            <form method="POST" action="{{ route('instagram.drafts.publish.retry', [$brand, $draft]) }}" class="mt-2 space-y-2">
                                @csrf
                                <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="confirm" value="1" required class="mt-0.5"> Saya sudah cek di Instagram bahwa postingan belum tayang</label>
                                <button type="submit" class="inline-flex items-center min-h-9 px-3 rounded-lg bg-red-600 text-xs font-semibold text-white hover:bg-red-700">Coba lagi dengan file yang sama</button>
                            </form>
                        </div>
                    @endif

                    @php
                        $defaultSchedule = $draft->scheduled_at && $draft->scheduled_at->isFuture()
                            ? $draft->scheduled_at
                            : now()->addDay()->setTimezone($tz)->setTime(19, 0);
                    @endphp
                    <form method="POST" action="{{ route('instagram.drafts.publish', [$brand, $draft]) }}" enctype="multipart/form-data" class="space-y-4"
                        x-data="{ busy: false, when: @js(old('when', 'now')) }" @submit="busy = true">
                        @csrf

                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">1. File</p>
                            <input type="file" name="media[]" accept=".jpg,.jpeg,.png,.webp,.mp4,.mov" {{ $draft->format === 'story' ? '' : 'multiple' }} required
                                class="block w-full text-sm text-slate-700 file:mr-3 file:min-h-10 file:px-4 file:rounded-xl file:border-0 file:bg-slate-100 file:text-sm file:font-semibold hover:file:bg-slate-200">
                            <ul class="mt-2 text-xs text-slate-500 space-y-0.5">
                                @if ($draft->format === 'story')
                                    <li>• Story: satu gambar atau satu video, tanpa caption</li>
                                @else
                                    <li>• 1 gambar = foto · 1 video = Reels · 2–10 file = carousel</li>
                                @endif
                                <li>• PNG/WEBP otomatis jadi JPEG · maks. 100 MB per file</li>
                            </ul>
                            @error('media') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            @error('media.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-1.5">2. Waktu</p>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center justify-center gap-2 min-h-10 rounded-xl border text-sm cursor-pointer"
                                    :class="when === 'now' ? 'border-brand-500 bg-brand-50 text-brand-700 font-semibold' : 'border-slate-300 text-slate-700'">
                                    <input type="radio" name="when" value="now" x-model="when" class="sr-only"> Posting sekarang
                                </label>
                                <label class="flex items-center justify-center gap-2 min-h-10 rounded-xl border text-sm cursor-pointer"
                                    :class="when === 'schedule' ? 'border-brand-500 bg-brand-50 text-brand-700 font-semibold' : 'border-slate-300 text-slate-700'">
                                    <input type="radio" name="when" value="schedule" x-model="when" class="sr-only"> Jadwalkan
                                </label>
                            </div>
                            <div x-show="when === 'schedule'" x-cloak class="mt-2">
                                <input type="datetime-local" name="scheduled_at" :required="when === 'schedule'"
                                    value="{{ old('scheduled_at', \Illuminate\Support\Carbon::instance($defaultSchedule)->setTimezone($tz)->format('Y-m-d\\TH:i')) }}"
                                    class="w-full min-h-10 rounded-xl border border-slate-300 px-3 text-sm">
                                <p class="text-xs text-slate-500 mt-1">WITA{{ $draft->scheduled_at && $draft->scheduled_at->isFuture() ? ' · diisi dari rencana mingguan' : '' }}</p>
                            </div>
                            @error('scheduled_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        @include('instagram._crosspost-options')

                        <label class="flex items-start gap-2 text-xs text-slate-700 leading-relaxed rounded-xl bg-slate-50 p-3">
                            <input type="checkbox" name="confirm" value="1" required class="mt-0.5">
                            <span>Isi, caption, dan file sudah saya cek. Konten ini tayang <strong>publik</strong> di {{ '@' . ($brand->ig_connected_username ?? '') }} dan tidak bisa ditarik dari dashboard.</span>
                        </label>
                        @error('confirm') <p class="text-xs text-red-600 -mt-2">{{ $message }}</p> @enderror

                        <button type="submit" :disabled="busy"
                            class="w-full inline-flex items-center justify-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition disabled:opacity-60">
                            <i class='bx bx-send' aria-hidden="true"></i> <span x-text="busy ? 'Mengunggah...' : (when === 'schedule' ? 'Simpan jadwal' : 'Posting sekarang')">Posting sekarang</span>
                        </button>
                    </form>
                @endif
            </x-card>

            @include('instagram._crosspost-status')
        </aside>

        {{-- ═══ KOLOM KIRI: editor ═══ --}}
        <div class="xl:col-span-2 xl:order-1">
            <x-card>
                {{-- x-data sengaja di div biasa: Blade tidak memproses @js di atribut komponen <x-card>. --}}
                <div x-data="draftEditor(@js([
                    'hook' => old('hook', $draft->hook),
                    'scores' => $draft->hook_scores,
                    'csrf' => csrf_token(),
                    'scoreUrl' => route('instagram.drafts.hooks.score', [$brand, $draft]),
                    'captionUrl' => route('instagram.drafts.caption.check', [$brand, $draft]),
                    'captionLength' => mb_strlen((string) old('caption', $draft->caption)),
                ]))">
                <form method="POST" action="{{ route('instagram.drafts.update', [$brand, $draft]) }}" class="divide-y divide-slate-100">
                    @csrf
                    @method('PUT')

                    {{-- Topik --}}
                    <div class="pb-6">
                        <label for="topic" class="block text-sm font-semibold text-slate-700 mb-1.5">Topik</label>
                        <input id="topic" type="text" name="topic" maxlength="255" value="{{ old('topic', $draft->topic) }}" class="w-full min-h-11 rounded-xl border border-slate-300 px-3 text-sm">
                    </div>

                    {{-- 1. HOOK --}}
                    <section class="py-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div class="flex items-start gap-3">
                                <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center shrink-0">1</span>
                                <div>
                                    <h2 class="font-semibold text-slate-800">Hook</h2>
                                    <p class="text-xs text-slate-500">Kalimat 1–3 detik pertama. Pilih satu atau tulis sendiri.</p>
                                </div>
                            </div>
                            @if (count($draft->hook_options ?? []) > 0)
                                <button type="button" @click="scoreHooks()" :disabled="scoring"
                                    class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                                    <i class='bx bx-bar-chart-square' aria-hidden="true"></i>
                                    <span x-text="scoring ? 'Menilai hook...' : (scores ? 'Nilai ulang hook' : 'Nilai hook (Claude)')">Nilai hook (Claude)</span>
                                </button>
                            @endif
                        </div>
                        <p x-show="scoreError" x-text="scoreError" class="text-xs text-red-600 mb-3"></p>

                        @if (count($draft->hook_options ?? []) > 0)
                            <div class="space-y-2 mb-4">
                                @foreach ($draft->hook_options as $option)
                                    <div class="rounded-xl border transition" x-data="{ open: false }"
                                        :class="hook === @js($option) ? 'border-brand-500 bg-brand-50/60' : 'border-slate-200 hover:border-slate-300'">
                                        <label class="flex items-start gap-3 px-4 py-3 cursor-pointer">
                                            <input type="radio" class="mt-1 shrink-0" :checked="hook === @js($option)" @change="hook = @js($option)">
                                            <span class="flex-1 min-w-0">
                                                <span class="block text-sm text-slate-800 leading-relaxed">{{ $option }}</span>
                                                <template x-if="scoreFor(@js($option))">
                                                    <span class="block mt-1 text-xs">
                                                        <span x-show="missing(@js($option), @js($criteria)).length === 0" class="text-emerald-700">Memenuhi semua kriteria</span>
                                                        <span x-show="missing(@js($option), @js($criteria)).length > 0" class="text-amber-700">
                                                            Kurang: <span x-text="missing(@js($option), @js($criteria)).join(' · ')"></span>
                                                        </span>
                                                        <button type="button" class="ml-2 font-semibold text-brand-700 hover:underline" @click.prevent="open = !open" x-text="open ? 'Tutup' : 'Lihat penilaian'"></button>
                                                    </span>
                                                </template>
                                            </span>
                                            <template x-if="scoreFor(@js($option))">
                                                <span class="shrink-0 flex flex-col items-end gap-1">
                                                    <span class="min-w-[2.5rem] text-center rounded-lg px-2 py-1 text-sm font-bold tabular-nums"
                                                        :class="scoreFor(@js($option)).score >= 75 ? 'bg-emerald-600 text-white' : (scoreFor(@js($option)).score >= 50 ? 'bg-amber-500 text-white' : 'bg-red-500 text-white')"
                                                        x-text="scoreFor(@js($option)).score"></span>
                                                    <span x-show="isBest(@js($option))" class="text-[11px] font-semibold text-emerald-700">Terbaik</span>
                                                </span>
                                            </template>
                                        </label>

                                        <template x-if="open && scoreFor(@js($option))">
                                            <div class="px-4 pb-4 ml-7 space-y-3">
                                                <p class="text-sm text-slate-600 leading-relaxed" x-text="scoreFor(@js($option)).reason"></p>
                                                <template x-if="scoreFor(@js($option)).improved && scoreFor(@js($option)).improved !== @js($option)">
                                                    <div class="rounded-xl bg-white border border-slate-200 p-3">
                                                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide mb-1">Usulan versi lebih kuat</p>
                                                        <p class="text-sm text-slate-800 leading-relaxed" x-text="scoreFor(@js($option)).improved"></p>
                                                        <button type="button" class="mt-2 inline-flex items-center min-h-8 px-3 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700"
                                                            @click="hook = scoreFor(@js($option)).improved">Pakai versi ini</button>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <label for="hook" class="block text-sm font-semibold text-slate-700 mb-1.5">Hook yang dipakai <span class="text-red-600">*</span></label>
                        <textarea id="hook" name="hook" rows="2" required x-model="hook" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm leading-relaxed"></textarea>
                    </section>

                    {{-- 2. NASKAH --}}
                    <section class="py-6">
                        <div class="flex items-start gap-3 mb-4">
                            <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</span>
                            <div>
                                <h2 class="font-semibold text-slate-800">Naskah</h2>
                                <p class="text-xs text-slate-500">Urutan adegan, teks di layar, dan voice over.</p>
                            </div>
                        </div>
                        <textarea name="script" required x-init="grow($el)" @input="grow($el)"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-7 text-slate-800 min-h-[12rem] resize-y">{{ old('script', $draft->script) }}</textarea>
                    </section>

                    {{-- 3. CAPTION & HASHTAG --}}
                    <section class="py-6">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div class="flex items-start gap-3">
                                <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center shrink-0">3</span>
                                <div>
                                    <h2 class="font-semibold text-slate-800">Caption & hashtag</h2>
                                    <p class="text-xs text-slate-500">Teks yang tampil di bawah postingan.</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="checkCaption()" :disabled="checking"
                                    class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                                    <i class='bx bx-spell-check' aria-hidden="true"></i> <span x-text="checking ? 'Mengecek...' : 'Cek caption (Claude)'">Cek caption (Claude)</span>
                                </button>
                                <button type="button"
                                    class="inline-flex items-center gap-1.5 min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    @click="navigator.clipboard.writeText($refs.caption.value + '\n\n' + $refs.hashtags.value); copied = 'caption'; setTimeout(() => copied = '', 2000)">
                                    <i class='bx bx-copy' aria-hidden="true"></i> <span x-text="copied === 'caption' ? 'Tersalin' : 'Salin semua'">Salin semua</span>
                                </button>
                            </div>
                        </div>

                        <textarea name="caption" x-ref="caption" required maxlength="2200" x-init="grow($el)" @input="grow($el); captionLength = $el.value.length"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-7 text-slate-800 min-h-[8rem] resize-y">{{ old('caption', $draft->caption) }}</textarea>
                        <p class="text-right text-xs mt-1" :class="captionLength > 2200 ? 'text-red-600' : 'text-slate-400'"><span x-text="captionLength"></span> / 2.200</p>

                        <p x-show="checkError" x-text="checkError" class="text-xs text-red-600 mt-2"></p>
                        <template x-if="check">
                            <div class="mt-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4 space-y-4">
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="rule in check.rules" :key="rule.label">
                                        <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs"
                                            :class="rule.ok ? 'border-emerald-200 bg-white text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-800'"
                                            :title="rule.detail">
                                            <i class="bx" :class="rule.ok ? 'bx-check' : 'bx-error-circle'" aria-hidden="true"></i>
                                            <span x-text="rule.label"></span>
                                        </span>
                                    </template>
                                </div>
                                <ul class="space-y-1 text-xs text-slate-600" x-show="check.rules.some(r => !r.ok)">
                                    <template x-for="rule in check.rules.filter(r => !r.ok)" :key="'d' + rule.label">
                                        <li><span class="font-semibold" x-text="rule.label + ':'"></span> <span x-text="rule.detail"></span></li>
                                    </template>
                                </ul>

                                <div x-show="check.issues && check.issues.length">
                                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Catatan Claude</p>
                                    <ul class="space-y-1.5">
                                        <template x-for="issue in check.issues" :key="issue">
                                            <li class="flex items-start gap-2 text-sm text-slate-700 leading-relaxed"><span class="text-slate-400">•</span><span x-text="issue"></span></li>
                                        </template>
                                    </ul>
                                </div>

                                <div x-show="check.improved">
                                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Versi perbaikan</p>
                                    <p class="text-sm text-slate-800 leading-7 whitespace-pre-line rounded-xl bg-white border border-slate-200 p-3" x-text="check.improved"></p>
                                    <div class="flex flex-wrap items-center gap-2 mt-2">
                                        <button type="button" @click="useImprovedCaption()" class="inline-flex items-center min-h-9 px-3 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700">Pakai versi ini</button>
                                        <button type="button" @click="check = null" class="inline-flex items-center min-h-9 px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
                                        <span class="text-xs text-slate-500">Lalu klik "Simpan perubahan".</span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <label for="hashtags" class="block text-sm font-semibold text-slate-700 mt-5 mb-1.5">Hashtag</label>
                        <textarea id="hashtags" name="hashtags" x-ref="hashtags" rows="2" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm leading-relaxed text-brand-700">{{ old('hashtags', $draft->hashtags) }}</textarea>
                    </section>

                    {{-- 4. ARAHAN VISUAL --}}
                    <section class="py-6">
                        <div class="flex items-start gap-3 mb-4">
                            <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center shrink-0">4</span>
                            <div>
                                <h2 class="font-semibold text-slate-800">Arahan visual</h2>
                                <p class="text-xs text-slate-500">Catatan untuk desainer atau videografer (opsional).</p>
                            </div>
                        </div>
                        <textarea name="visual_notes" x-init="grow($el)" @input="grow($el)" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-7 min-h-[5rem] resize-y">{{ old('visual_notes', $draft->visual_notes) }}</textarea>
                    </section>

                    <div class="pt-6 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                        <p class="text-xs text-slate-500">Menyimpan perubahan mengembalikan status ke draf sampai disetujui lagi.</p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                            <i class='bx bx-save' aria-hidden="true"></i> Simpan perubahan
                        </button>
                    </div>
                </form>
                </div>
            </x-card>

            <form method="POST" action="{{ route('instagram.drafts.destroy', [$brand, $draft]) }}" class="mt-4 text-right" onsubmit="return confirm('Hapus draf ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold text-red-600 hover:underline">Hapus draf ini</button>
            </form>
        </div>
    </div>
@endsection
