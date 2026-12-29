<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\SeoArticle;
use App\Models\SeoContentBrief;
use App\Services\Article\ArticleWorkflow;
use App\Services\Article\ContentBriefGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Content brief & outline generator (ART-08).
 */
class SeoContentBriefController extends Controller
{
    public function create()
    {
        return view('articles.brief-form', ['intents' => SeoContentBrief::INTENTS]);
    }

    public function store(Request $request, ContentBriefGenerator $generator)
    {
        $data = $request->validate([
            'main_keyword' => ['required', 'string', 'max:255'],
            'secondary' => ['nullable', 'string', 'max:3000'],
            'audience' => ['required', 'string', 'max:1000'],
            'intent' => ['required', Rule::in(array_keys(SeoContentBrief::INTENTS))],
            'website' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'audience.required' => 'Target pembaca wajib diisi agar outline sesuai.',
        ]);

        $secondary = collect(preg_split('/[\r\n,]+/', (string) ($data['secondary'] ?? '')))->map(fn ($k) => trim($k))->filter()->unique()->values()->all();

        try {
            $brief = $generator->generate($data['main_keyword'], $secondary, $data['audience'], $data['intent'], (string) ($data['notes'] ?? ''), (string) ($data['website'] ?? ''));
        } catch (ProviderException $e) {
            Log::warning('Generate brief gagal.', $e->context());

            return back()->withInput()->with('error', $e->getMessage());
        }

        $record = SeoContentBrief::create([
            'main_keyword' => $data['main_keyword'],
            'secondary_keywords' => $secondary,
            'audience' => $data['audience'],
            'intent' => $data['intent'],
            'website' => $data['website'] ?? null,
            'notes' => $data['notes'] ?? null,
            'brief' => $brief,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->route('articles.briefs.show', $record)->with('success', 'Brief dan outline dibuat. Tinjau dan edit sebelum dipakai menulis.');
    }

    public function show(SeoContentBrief $brief)
    {
        return view('articles.brief', compact('brief'));
    }

    public function update(Request $request, SeoContentBrief $brief)
    {
        $data = $request->validate([
            'outline_text' => ['required', 'string', 'max:20000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'slug' => ['nullable', 'string', 'max:255'],
            'notes_for_writer' => ['nullable', 'string', 'max:3000'],
        ]);

        $content = $brief->brief ?? [];
        $content['outline'] = SeoContentBrief::parseOutlineText($data['outline_text']);
        $content['meta_title'] = (string) ($data['meta_title'] ?? '');
        $content['meta_description'] = (string) ($data['meta_description'] ?? '');
        $content['slug'] = (string) ($data['slug'] ?? '');
        $content['notes_for_writer'] = (string) ($data['notes_for_writer'] ?? '');
        $content['edited_at'] = now()->toIso8601String();
        $brief->update(['brief' => $content]);

        return back()->with('success', 'Brief disimpan.');
    }

    /** Jadikan brief sebagai artikel baru: outline menjadi kerangka konten. */
    public function toArticle(Request $request, SeoContentBrief $brief, ArticleWorkflow $workflow)
    {
        if ($brief->article) {
            return redirect()->route('articles.edit', $brief->article)->with('success', 'Brief ini sudah punya artikel. Lanjutkan menulis di sini.');
        }

        $content = $brief->brief ?? [];
        $html = [];
        $title = $content['title_options'][0] ?? $brief->main_keyword;
        foreach ($brief->outline() as $row) {
            if ($row['level'] === 'h1') {
                $title = $row['text'];
                continue; // judul artikel = H1, ditampilkan CMS di luar konten
            }
            $html[] = '<' . $row['level'] . '>' . e($row['text']) . '</' . $row['level'] . '>';
            if ($row['points'] !== []) {
                $html[] = '<ul>' . collect($row['points'])->map(fn ($p) => '<li>' . e($p) . '</li>')->implode('') . '</ul>';
            }
        }

        $article = $workflow->save(new SeoArticle(), [
            'title' => $title,
            'website' => $brief->website,
            'article_type' => 'blog',
            'main_keyword' => $brief->main_keyword,
            'secondary_keywords' => collect($brief->secondary_keywords ?? [])->map(fn ($k) => ['keyword' => $k, 'source' => 'tim'])
                ->merge(collect($content['suggested_secondary_keywords'] ?? [])->map(fn ($k) => ['keyword' => $k, 'source' => 'saran']))
                ->unique(fn ($r) => mb_strtolower($r['keyword']))->values()->all(),
            'meta_title' => $content['meta_title'] ?? null,
            'meta_description' => $content['meta_description'] ?? null,
            'slug' => $content['slug'] ?? null,
            'content_html' => implode("\n", $html),
        ], $request->user()?->id, 'Kerangka dari brief');

        $brief->update(['seo_article_id' => $article->id]);

        return redirect()->route('articles.edit', $article)->with('success', 'Artikel dibuat dari brief. Kerangka heading sudah terisi; ganti poin-poin dengan tulisan lengkap.');
    }

    public function destroy(SeoContentBrief $brief)
    {
        $brief->delete();

        return redirect()->route('articles.index')->with('success', 'Brief dihapus.');
    }
}
