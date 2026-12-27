@extends('layouts.app')
@section('title', 'Rencana Mingguan · ' . $brand->name)

@section('content')
    <x-page-header :title="'Rencana ' . $plan->weekLabel()">
        <x-slot:subtitle>{{ $brand->name }} · 7 hari konten</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ route('instagram.brands.show', $brand) }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Kembali ke studio</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @if ($plan->isGenerating())
        <div class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4 text-sm text-blue-800">
            <i class='bx bx-loader-alt bx-spin text-xl' aria-hidden="true"></i>
            <div>
                <p class="font-semibold">Claude sedang menyusun rencana 7 hari.</p>
                <p>Biasanya 1–3 menit. Halaman ini memperbarui sendiri setiap 20 detik.</p>
            </div>
        </div>
        <script>
            setTimeout(function () { window.location.reload(); }, 20000);
        </script>
    @elseif ($plan->status === \App\Models\InstagramWeeklyPlan::STATUS_FAILED)
        <div class="rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700">
            <p class="font-semibold mb-1">Rencana gagal dibuat.</p>
            <p>{{ $plan->error }}</p>
            <form method="POST" action="{{ route('instagram.plans.regenerate', [$brand, $plan]) }}" class="mt-3">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 min-h-10 px-4 rounded-xl bg-red-600 text-sm font-semibold text-white hover:bg-red-700 transition">
                    <i class='bx bx-refresh' aria-hidden="true"></i> Buat ulang
                </button>
            </form>
            <form method="POST" action="{{ route('instagram.plans.destroy', [$brand, $plan]) }}" class="mt-2" onsubmit="return confirm('Hapus rencana ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm font-semibold text-red-700 hover:underline">Hapus rencana ini</button>
            </form>
        </div>
    @else
        @php
            $tz = config('finance.timezone', 'Asia/Makassar');
            $approved = $plan->status === \App\Models\InstagramWeeklyPlan::STATUS_APPROVED;
            $formats = \App\Models\InstagramContentDraft::FORMATS;
            $verdictLabel = ['layak' => 'Layak dipakai', 'perbaiki' => 'Perlu diperbaiki', 'ganti' => 'Sebaiknya diganti'];
            $verdictStyle = ['layak' => 'text-emerald-700', 'perbaiki' => 'text-amber-700', 'ganti' => 'text-red-600'];
            $formatColor = ['reel' => 'bg-rose-100 text-rose-700', 'carousel' => 'bg-sky-100 text-sky-700', 'single' => 'bg-emerald-100 text-emerald-700', 'story' => 'bg-amber-100 text-amber-800'];
        @endphp

        <script>
            function growTextarea(el) { el.style.height = 'auto'; el.style.height = (el.scrollHeight + 2) + 'px'; }
        </script>

        <form method="POST" action="{{ route('instagram.plans.update', [$brand, $plan]) }}" id="plan-form">
            @csrf
            @method('PUT')

            {{-- Ringkasan: strategi + status --}}
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6 items-start">
                <x-card class="xl:col-span-2">
                    <div x-data="{ edit: false }">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <h2 class="font-semibold text-slate-800">Strategi minggu ini</h2>
                            <button type="button" @click="edit = !edit; $nextTick(() => edit && growTextarea($refs.summary))" class="text-xs font-semibold text-brand-700 hover:underline" x-text="edit ? 'Selesai' : 'Edit'">Edit</button>
                        </div>
                        <p x-show="!edit" class="text-sm text-slate-700 leading-7 max-w-3xl whitespace-pre-line">{{ old('summary', $plan->summary) ?: 'Belum ada ringkasan strategi.' }}</p>
                        <textarea x-show="edit" x-cloak x-ref="summary" name="summary" @input="growTextarea($el)"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-7">{{ old('summary', $plan->summary) }}</textarea>
                        @if ($plan->goal)
                            <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3">
                                <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide mb-0.5">Tujuan yang diminta</p>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $plan->goal }}</p>
                            </div>
                        @endif
                    </div>
                </x-card>

                <x-card>
                    <h2 class="font-semibold text-slate-800 mb-3">Status</h2>
                    @if ($approved)
                        <x-badge color="emerald">Disetujui</x-badge>
                        <p class="text-xs text-slate-500 mt-2">{{ \App\Support\LocalTime::format($plan->approved_at) }}</p>
                    @else
                        <x-badge color="amber">Siap ditinjau</x-badge>
                        <button type="submit" form="plan-approve"
                            class="mt-3 w-full inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-xl bg-emerald-600 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                            <i class='bx bx-check' aria-hidden="true"></i> Setujui rencana
                        </button>
                    @endif
                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <button type="submit" form="plan-review" x-data="{ busy: false }" @click="busy = true" :disabled="busy"
                            class="w-full inline-flex items-center justify-center gap-2 min-h-10 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                            <i class='bx bx-check-shield' aria-hidden="true"></i>
                            <span x-text="busy ? 'Menilai... (±20 detik)' : @js($plan->review ? 'Nilai ulang rencana' : 'Nilai rencana (Claude)')">{{ $plan->review ? 'Nilai ulang rencana' : 'Nilai rencana (Claude)' }}</span>
                        </button>
                        @if ($plan->review)
                            @php
                                $verdictCount = collect($plan->review['days'] ?? [])->countBy('verdict');
                            @endphp
                            <div class="mt-3 flex flex-wrap gap-1.5 text-[11px] font-semibold">
                                <span class="rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5">{{ $verdictCount['layak'] ?? 0 }} layak</span>
                                <span class="rounded-full bg-amber-100 text-amber-800 px-2 py-0.5">{{ $verdictCount['perbaiki'] ?? 0 }} perbaiki</span>
                                <span class="rounded-full bg-red-100 text-red-700 px-2 py-0.5">{{ $verdictCount['ganti'] ?? 0 }} ganti</span>
                            </div>
                            @if (filled($plan->review['overall'] ?? null))
                                <p class="text-xs text-slate-600 leading-relaxed mt-2">{{ $plan->review['overall'] }}</p>
                            @endif
                            <p class="text-[11px] text-slate-400 mt-1">Dinilai {{ \App\Support\LocalTime::format($plan->reviewed_at) }}</p>
                        @else
                            <p class="text-xs text-slate-500 mt-2">Claude menandai tiap hari: layak dipakai, perlu diperbaiki, atau sebaiknya diganti.</p>
                        @endif
                    </div>

                    <ol class="mt-4 space-y-1.5 text-xs text-slate-600">
                        <li>1. Nilai dan edit tiap hari</li>
                        <li>2. Setujui rencana</li>
                        <li>3. Klik <strong>Jadikan draf</strong>: Claude melengkapi hook dan arahan visual</li>
                        <li>4. Cek draf, unggah file, lalu jadwalkan</li>
                    </ol>
                </x-card>
            </div>

            {{-- Detail per hari --}}
            <div class="space-y-3">
                @foreach ($plan->days as $i => $day)
                    @php
                        $date = \Illuminate\Support\Carbon::parse($day['date'])->locale('id');
                        $review = $plan->reviewFor((int) $day['day']);
                    @endphp
                    <div id="day-{{ $day['day'] }}" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white" x-data="{ open: false }">
                        <div class="flex flex-col md:flex-row md:items-center gap-3 p-4">
                            <button type="button" @click="open = !open" class="flex items-start gap-4 flex-1 min-w-0 text-left">
                                <span class="w-12 shrink-0 rounded-xl bg-slate-50 border border-slate-200 text-center py-1.5">
                                    <span class="block text-[10px] font-semibold text-slate-500 uppercase">{{ $date->translatedFormat('D') }}</span>
                                    <span class="block text-lg font-bold text-slate-900 leading-tight">{{ $date->translatedFormat('d') }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-1.5 mb-1">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $formatColor[$day['format']] ?? 'bg-slate-100 text-slate-700' }}">{{ $formats[$day['format']] ?? $day['format'] }}</span>
                                        @if (filled($day['pillar'] ?? null))
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">{{ $day['pillar'] }}</span>
                                        @endif
                                        @if (filled($day['best_time'] ?? null))
                                            <span class="text-[11px] text-slate-500"><i class='bx bx-time-five' aria-hidden="true"></i> {{ $day['best_time'] }} WITA</span>
                                        @endif
                                    </span>
                                    <span class="block text-sm font-semibold text-slate-800 leading-snug break-words">{{ $day['topic'] ?: 'Tanpa topik' }}</span>
                                    @if (filled($day['hook'] ?? null))
                                        <span class="block text-xs text-slate-500 mt-0.5 line-clamp-1">Hook: {{ $day['hook'] }}</span>
                                    @endif
                                    @if ($review && $review['verdict'] !== 'layak' && filled($review['suggestion']))
                                        <span class="block text-xs mt-0.5 line-clamp-1 {{ $verdictStyle[$review['verdict']] ?? '' }}">Saran: {{ $review['suggestion'] }}</span>
                                    @endif
                                </span>
                                <i class='bx bx-chevron-down text-xl text-slate-400 shrink-0 mt-2 transition' :class="open && 'rotate-180'" aria-hidden="true"></i>
                            </button>
                                        @if ($review)
                                <span class="shrink-0 flex items-center gap-2 md:flex-col md:items-end md:gap-1">
                                    <span class="min-w-[2.5rem] text-center rounded-lg px-2 py-1 text-sm font-bold tabular-nums
                                        {{ $review['score'] >= 75 ? 'bg-emerald-600 text-white' : ($review['score'] >= 50 ? 'bg-amber-500 text-white' : 'bg-red-500 text-white') }}">{{ $review['score'] }}</span>
                                    <span class="text-[11px] font-semibold {{ $verdictStyle[$review['verdict']] ?? 'text-slate-600' }}">{{ $verdictLabel[$review['verdict']] ?? $review['verdict'] }}</span>
                                </span>
                            @endif
                            <button type="submit" form="day-draft-{{ $day['day'] }}" x-data="{ busy: false }" @click="busy = true" :disabled="busy"
                                class="shrink-0 inline-flex items-center justify-center gap-1.5 min-h-9 px-3 rounded-lg bg-brand-600 text-xs font-semibold text-white hover:bg-brand-700 transition disabled:opacity-60">
                                <i class='bx bx-edit' aria-hidden="true"></i> <span x-text="busy ? 'Menyiapkan draf... (±30 detik)' : 'Jadikan draf'">Jadikan draf</span>
                            </button>
                        </div>

                        {{-- Isian tetap ada di halaman walau ditutup, supaya ikut tersimpan. --}}
                        <div x-show="open" x-cloak class="border-t border-slate-100 p-4 sm:p-5 space-y-4">
                            @if ($review && (filled($review['reason']) || filled($review['suggestion'])))
                                <div class="rounded-xl px-4 py-3 text-sm {{ $review['verdict'] === 'layak' ? 'bg-emerald-50 text-emerald-900' : ($review['verdict'] === 'ganti' ? 'bg-red-50 text-red-900' : 'bg-amber-50 text-amber-900') }}">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide opacity-70 mb-0.5">Penilaian Claude · {{ $verdictLabel[$review['verdict']] ?? '' }}</p>
                                    @if (filled($review['reason'])) <p class="leading-relaxed">{{ $review['reason'] }}</p> @endif
                                    @if (filled($review['suggestion'])) <p class="leading-relaxed mt-1"><span class="font-semibold">Saran:</span> {{ $review['suggestion'] }}</p> @endif
                                </div>
                            @endif
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="block">
                                    <span class="block text-xs font-semibold text-slate-600 mb-1">Format</span>
                                    <select name="days[{{ $i }}][format]" class="w-full min-h-10 rounded-xl border border-slate-300 px-3 text-sm bg-white">
                                        @foreach ($formats as $value => $label)
                                            <option value="{{ $value }}" @selected(old("days.$i.format", $day['format']) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block">
                                    <span class="block text-xs font-semibold text-slate-600 mb-1">Pilar</span>
                                    <input type="text" name="days[{{ $i }}][pillar]" value="{{ old("days.$i.pillar", $day['pillar']) }}" class="w-full min-h-10 rounded-xl border border-slate-300 px-3 text-sm">
                                </label>
                                <label class="block">
                                    <span class="block text-xs font-semibold text-slate-600 mb-1">Jam posting (WITA)</span>
                                    <input type="text" name="days[{{ $i }}][best_time]" value="{{ old("days.$i.best_time", $day['best_time']) }}" placeholder="19:00" class="w-full min-h-10 rounded-xl border border-slate-300 px-3 text-sm">
                                </label>
                            </div>
                            <label class="block">
                                <span class="block text-xs font-semibold text-slate-600 mb-1">Topik</span>
                                <input type="text" name="days[{{ $i }}][topic]" value="{{ old("days.$i.topic", $day['topic']) }}" class="w-full min-h-10 rounded-xl border border-slate-300 px-3 text-sm">
                            </label>
                            @foreach (['hook' => ['Hook', '3rem'], 'script' => ['Naskah', '10rem'], 'caption' => ['Caption', '6rem'], 'hashtags' => ['Hashtag', '3rem']] as $field => [$label, $min])
                                <label class="block">
                                    <span class="block text-xs font-semibold text-slate-600 mb-1">{{ $label }}</span>
                                    <textarea name="days[{{ $i }}][{{ $field }}]" x-effect="open && $nextTick(() => growTextarea($el))" @input="growTextarea($el)" style="min-height: {{ $min }}"
                                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm leading-7 {{ $field === 'hashtags' ? 'text-brand-700' : 'text-slate-800' }}">{{ old("days.$i.$field", $day[$field]) }}</textarea>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="sticky bottom-0 mt-6 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2 rounded-2xl border border-slate-200 bg-white/95 backdrop-blur px-5 py-3 shadow-sm">
                <p class="text-xs text-slate-500">Menyimpan perubahan mengembalikan status ke "Siap ditinjau" sampai disetujui lagi.</p>
                <button type="submit" class="inline-flex items-center justify-center gap-2 min-h-11 px-5 rounded-xl bg-brand-600 text-sm font-semibold text-white hover:bg-brand-700 transition">
                    <i class='bx bx-save' aria-hidden="true"></i> Simpan perubahan
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('instagram.plans.destroy', [$brand, $plan]) }}" class="mt-4 text-right"
            onsubmit="return confirm('Hapus rencana ini? Draf yang sudah dibuat dari rencana ini tidak ikut terhapus.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-semibold text-red-600 hover:underline">Hapus rencana ini</button>
        </form>

        {{-- Form terpisah (form tidak boleh bersarang). --}}
        <form method="POST" action="{{ route('instagram.plans.review', [$brand, $plan]) }}" id="plan-review" class="hidden">
            @csrf
        </form>
        @unless ($approved)
            <form method="POST" action="{{ route('instagram.plans.approve', [$brand, $plan]) }}" id="plan-approve" class="hidden">
                @csrf
            </form>
        @endunless
        @foreach ($plan->days as $day)
            <form method="POST" action="{{ route('instagram.plans.day-to-draft', [$brand, $plan, $day['day']]) }}" id="day-draft-{{ $day['day'] }}" class="hidden">
                @csrf
            </form>
        @endforeach
    @endif
@endsection
