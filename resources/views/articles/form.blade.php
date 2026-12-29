@extends('layouts.app')
@section('title', $article->exists ? 'Edit Artikel' : 'Cek Artikel Baru')

@php
    $sanitizer = app(\App\Services\Article\HtmlSanitizer::class);
    $content = $sanitizer->clean(old('content_html', $article->content_html));
    $titleRange = config('article_seo.meta_title');
    $descRange = config('article_seo.meta_description');
    $input = 'w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 focus:ring-brand-500';
    $label = 'block text-sm font-semibold text-slate-700 mb-1';
    $hint = 'mt-1 text-xs text-slate-500';
@endphp

@section('content')
    <x-page-header :title="$article->exists ? 'Edit artikel' : 'Cek artikel baru'">
        <x-slot:subtitle>{{ $article->exists ? $article->title : 'Tempel artikel atau ambil dari URL. Hasil pemeriksaan keluar setelah disimpan.' }}</x-slot:subtitle>
        <x-slot:actions>
            <a href="{{ $article->exists ? route('articles.show', $article) : route('articles.index') }}"
                class="inline-flex items-center min-h-11 px-4 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Batal</a>
        </x-slot:actions>
    </x-page-header>

    @include('instagram._flash')

    @unless ($article->exists)
        <x-card padding="p-5" class="mb-6">
            <form method="POST" action="{{ route('articles.import') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <div class="md:col-span-6">
                    <label class="{{ $label }}" for="import-url">Ambil dari URL artikel yang sudah terbit</label>
                    <input id="import-url" type="text" name="url" value="{{ old('url') }}" placeholder="https://exitobali.com/blog/judul-artikel" class="{{ $input }}">
                </div>
                <div class="md:col-span-3">
                    <label class="{{ $label }}" for="import-keyword">Keyword utama</label>
                    <input id="import-keyword" type="text" name="main_keyword" value="{{ old('main_keyword') }}" class="{{ $input }}">
                </div>
                <div class="md:col-span-3">
                    <button class="w-full min-h-11 rounded-xl bg-slate-800 px-4 text-sm font-semibold text-white hover:bg-slate-900 disabled:opacity-60" :disabled="busy">
                        <span x-show="!busy">Ambil & periksa</span><span x-show="busy" x-cloak>Mengambil…</span>
                    </button>
                </div>
                <p class="md:col-span-12 text-xs text-slate-500">Judul, meta title, meta description, slug, dan isi artikel diambil otomatis. Atau isi form di bawah secara manual.</p>
            </form>
        </x-card>
    @endunless

    <script>
        // Editor artikel: tempel dari Google Docs/Word tetap membawa heading; HTML dibersihkan di server.
        function articleForm(config) {
            return {
                html: false,
                metaTitle: config.metaTitle, metaDescription: config.metaDescription, slug: config.slug,
                options: [], suggesting: false, suggestError: '',
                init() { this.$refs.hidden.value = this.$refs.editor.innerHTML; },
                cmd(command, value = null) {
                    if (this.html) return;
                    this.$refs.editor.focus();
                    document.execCommand(command, false, value);
                    this.sync();
                },
                block(tag) { this.cmd('formatBlock', '<' + tag + '>'); },
                link() {
                    const url = prompt('Alamat link (https://… atau /halaman):');
                    if (url) this.cmd('createLink', url);
                },
                sync() { this.$refs.hidden.value = this.$refs.editor.innerHTML; },
                toggleHtml() {
                    if (this.html) { this.$refs.editor.innerHTML = this.$refs.source.value; }
                    else { this.$refs.source.value = this.$refs.editor.innerHTML; }
                    this.html = !this.html;
                    this.sync();
                },
                beforeSubmit() {
                    if (this.html) { this.$refs.editor.innerHTML = this.$refs.source.value; }
                    this.sync();
                },
                async suggest() {
                    this.suggesting = true; this.suggestError = ''; this.options = [];
                    this.beforeSubmit();
                    try {
                        const res = await fetch(config.suggestUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                            body: JSON.stringify({
                                title: this.$refs.title.value,
                                main_keyword: this.$refs.keyword.value,
                                content_html: this.$refs.hidden.value,
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok) { this.options = data.options || []; if (!this.options.length) this.suggestError = 'Claude tidak memberi saran. Coba lagi.'; }
                        else { this.suggestError = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Saran gagal dibuat.'); }
                    } catch (e) { this.suggestError = 'Saran gagal dibuat.'; }
                    this.suggesting = false;
                },
                use(option) { this.metaTitle = option.meta_title; this.metaDescription = option.meta_description; this.slug = option.slug; },
                tone(length, min, max) { return length === 0 ? 'text-slate-400' : (length < min || length > max ? 'text-amber-600' : 'text-emerald-600'); },
            };
        }
    </script>

    <form method="POST" action="{{ $article->exists ? route('articles.update', $article) : route('articles.store') }}"
        x-data="articleForm(@js([
            'metaTitle' => old('meta_title', $article->meta_title) ?? '',
            'metaDescription' => old('meta_description', $article->meta_description) ?? '',
            'slug' => old('slug', $article->slug) ?? '',
            'suggestUrl' => route('articles.suggest-meta'),
            'csrf' => csrf_token(),
        ]))" @submit="beforeSubmit()">
        @csrf
        @if ($article->exists)
            @method('PUT')
        @endif

        <x-card padding="p-5" class="mb-6">
            <label class="{{ $label }}" for="title">Judul artikel (H1)</label>
            <input id="title" x-ref="title" type="text" name="title" value="{{ old('title', $article->title) }}" required class="{{ $input }} text-base font-semibold">
            <p class="{{ $hint }}">Bila CMS (mis. WordPress) menampilkan judul sebagai H1, tidak perlu menulis H1 lagi di isi artikel.</p>
        </x-card>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="xl:col-span-2 space-y-6">
                <x-card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 px-3 py-2">
                        @foreach ([['p', 'Paragraf'], ['h2', 'H2'], ['h3', 'H3'], ['h4', 'H4']] as [$tag, $text])
                            <button type="button" @click="block('{{ $tag }}')" :disabled="html"
                                class="min-h-9 px-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-white disabled:opacity-40">{{ $text }}</button>
                        @endforeach
                        <span class="w-px h-6 bg-slate-200 mx-1"></span>
                        <button type="button" @click="cmd('bold')" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Tebal"><i class='bx bx-bold'></i></button>
                        <button type="button" @click="cmd('italic')" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Miring"><i class='bx bx-italic'></i></button>
                        <button type="button" @click="cmd('insertUnorderedList')" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Daftar"><i class='bx bx-list-ul'></i></button>
                        <button type="button" @click="cmd('insertOrderedList')" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Daftar bernomor"><i class='bx bx-list-ol'></i></button>
                        <button type="button" @click="link()" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Link"><i class='bx bx-link'></i></button>
                        <button type="button" @click="cmd('removeFormat')" :disabled="html" class="min-h-9 w-9 rounded-lg text-slate-700 hover:bg-white disabled:opacity-40" title="Hapus format"><i class='bx bx-eraser'></i></button>
                        <button type="button" @click="toggleHtml()" class="ml-auto min-h-9 px-3 rounded-lg text-sm font-semibold text-slate-600 hover:bg-white">
                            <span x-text="html ? 'Kembali ke editor' : 'Lihat HTML'"></span>
                        </button>
                    </div>
                    <div x-ref="editor" x-show="!html" contenteditable="true" @input="sync()" @blur="sync()"
                        class="article-editor min-h-[480px] max-h-[75vh] overflow-y-auto px-6 py-5 text-[15px] leading-relaxed text-slate-800 focus:outline-none">{!! $content !!}</div>
                    <textarea x-ref="source" x-show="html" x-cloak class="w-full min-h-[480px] px-6 py-5 font-mono text-xs text-slate-700 border-0 focus:ring-0"></textarea>
                    <input type="hidden" name="content_html" x-ref="hidden">
                </x-card>
                <p class="-mt-4 text-xs text-slate-500">Tempel langsung dari Google Docs atau Word; heading dan link ikut terbawa. Format warna/huruf dibuang saat disimpan.</p>

                <x-card padding="p-5" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-slate-900">Metadata</p>
                        <button type="button" @click="suggest()" :disabled="suggesting"
                            class="inline-flex items-center gap-2 min-h-10 px-3 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60">
                            <i class='bx bx-bulb'></i><span x-text="suggesting ? 'Membuat saran…' : 'Saran metadata (Claude)'"></span>
                        </button>
                    </div>
                    <p x-show="suggestError" x-text="suggestError" class="text-sm text-red-600" x-cloak></p>
                    <div x-show="options.length" x-cloak class="space-y-2">
                        <template x-for="option in options">
                            <button type="button" @click="use(option)" class="w-full text-left rounded-xl border border-slate-200 px-4 py-3 hover:border-brand-400">
                                <p class="text-sm font-semibold text-blue-700" x-text="option.meta_title"></p>
                                <p class="text-xs text-emerald-700" x-text="'/' + option.slug"></p>
                                <p class="text-sm text-slate-600 mt-0.5" x-text="option.meta_description"></p>
                                <p class="text-xs text-brand-600 mt-1 font-semibold">Pakai opsi ini</p>
                            </button>
                        </template>
                    </div>
                    <div>
                        <div class="flex justify-between"><label class="{{ $label }}" for="meta_title">Meta title</label>
                            <span class="text-xs font-semibold" :class="tone(metaTitle.length, {{ $titleRange['min'] }}, {{ $titleRange['max'] }})" x-text="metaTitle.length + ' / {{ $titleRange['max'] }}'"></span></div>
                        <input id="meta_title" type="text" name="meta_title" x-model="metaTitle" class="{{ $input }}">
                    </div>
                    <div>
                        <div class="flex justify-between"><label class="{{ $label }}" for="meta_description">Meta description</label>
                            <span class="text-xs font-semibold" :class="tone(metaDescription.length, {{ $descRange['min'] }}, {{ $descRange['max'] }})" x-text="metaDescription.length + ' / {{ $descRange['max'] }}'"></span></div>
                        <textarea id="meta_description" name="meta_description" rows="3" x-model="metaDescription" class="{{ $input }}"></textarea>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="slug">Slug</label>
                        <input id="slug" type="text" name="slug" x-model="slug" placeholder="jasa-pembuatan-website-bali" class="{{ $input }}">
                    </div>
                    <p class="text-xs text-slate-500">Panjang karakter adalah panduan tampilan di Google, bukan jaminan Google menampilkannya persis.</p>
                </x-card>
            </div>

            <div class="space-y-6">
                <x-card padding="p-5" class="space-y-4">
                    <div>
                        <label class="{{ $label }}" for="main_keyword">Keyword utama</label>
                        <input id="main_keyword" x-ref="keyword" type="text" name="main_keyword" value="{{ old('main_keyword', $article->main_keyword) }}" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}" for="secondary_team">Keyword turunan dari tim</label>
                        <textarea id="secondary_team" name="secondary_team" rows="5" class="{{ $input }}" placeholder="satu keyword per baris">{{ old('secondary_team', implode("\n", $article->secondaryBySource('tim'))) }}</textarea>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="secondary_suggested">Saran otomatis</label>
                        <textarea id="secondary_suggested" name="secondary_suggested" rows="3" class="{{ $input }}" placeholder="dari brief / Claude">{{ old('secondary_suggested', implode("\n", $article->secondaryBySource('saran'))) }}</textarea>
                        <p class="{{ $hint }}">Dipisah dari keyword tim supaya jelas mana yang ditargetkan dan mana yang hanya saran. Hapus baris yang tidak dipakai.</p>
                    </div>
                </x-card>

                <x-card padding="p-5" class="space-y-4">
                    <div>
                        <label class="{{ $label }}" for="article_type">Jenis artikel</label>
                        <select id="article_type" name="article_type" class="{{ $input }}">
                            @foreach ($profiles as $key => $profile)
                                <option value="{{ $key }}" @selected(old('article_type', $article->profileKey()) === $key)>{{ $profile['label'] }} (min. {{ $profile['min_words'] }} kata)</option>
                            @endforeach
                        </select>
                        <p class="{{ $hint }}">Menentukan checklist: panjang minimal, wajib FAQ, wajib link eksternal, dll.</p>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="website">Website</label>
                        <input id="website" type="text" name="website" value="{{ old('website', $article->website) }}" placeholder="exitobali.com" class="{{ $input }}">
                        <p class="{{ $hint }}">Untuk mengenali link internal dan mengecek metadata ganda dengan artikel lain di website yang sama.</p>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="source_url">URL artikel (bila sudah terbit)</label>
                        <input id="source_url" type="url" name="source_url" value="{{ old('source_url', $article->source_url) }}" class="{{ $input }}">
                    </div>
                </x-card>

                <x-card padding="p-5" class="space-y-3">
                    <div>
                        <label class="{{ $label }}" for="version_note">Catatan perubahan</label>
                        <input id="version_note" type="text" name="version_note" maxlength="255" placeholder="mis. tambah FAQ, perbaiki meta" class="{{ $input }}">
                        <p class="{{ $hint }}">Setiap simpan dengan perubahan dicatat sebagai versi baru.</p>
                    </div>
                    <button type="submit" class="w-full min-h-11 rounded-xl bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
                        Simpan & periksa
                    </button>
                </x-card>
            </div>
        </div>
    </form>

    <style>
        .article-editor h1 { font-size: 1.6rem; font-weight: 700; margin: 1rem 0 .5rem; }
        .article-editor h2 { font-size: 1.3rem; font-weight: 700; margin: 1.2rem 0 .4rem; }
        .article-editor h3 { font-size: 1.1rem; font-weight: 700; margin: 1rem 0 .3rem; }
        .article-editor h4 { font-size: 1rem; font-weight: 700; margin: .8rem 0 .3rem; }
        .article-editor p { margin: .5rem 0; }
        .article-editor ul { list-style: disc; padding-left: 1.5rem; margin: .5rem 0; }
        .article-editor ol { list-style: decimal; padding-left: 1.5rem; margin: .5rem 0; }
        .article-editor a { color: #4f46e5; text-decoration: underline; }
        .article-editor img { max-width: 100%; height: auto; border-radius: .5rem; }
        .article-editor:empty:before { content: 'Tempel atau tulis isi artikel di sini…'; color: #94a3b8; }
    </style>
@endsection
