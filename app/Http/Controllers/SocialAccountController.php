<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Models\InstagramContentDraft;
use App\Models\SocialAccount;
use App\Models\SocialCrosspost;
use App\Services\Instagram\MetaClient;
use App\Services\Social\CrosspostManager;
use App\Services\Social\ThreadsClient;
use App\Services\Social\TikTokClient;
use App\Services\Social\YouTubeClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Kanal posting brand: hubungkan Facebook Page, Threads, TikTok, dan YouTube
 * supaya konten yang tayang di Instagram ikut terposting otomatis.
 *
 * Password tidak pernah melewati sistem ini: login dilakukan di halaman
 * masing-masing platform, sistem hanya menerima token (disimpan terenkripsi).
 */
class SocialAccountController extends Controller
{
    private const SESSION_KEY = 'social_oauth';

    public function index(InstagramBrand $brand, ThreadsClient $threads, TikTokClient $tiktok, YouTubeClient $youtube)
    {
        $accounts = $brand->socialAccounts()->get()->keyBy('platform');

        return view('instagram.channels', [
            'brand' => $brand,
            'accounts' => $accounts,
            'configured' => [
                'facebook' => $brand->isConnected(),
                'threads' => $threads->isConfigured(),
                'tiktok' => $tiktok->isConfigured(),
                'youtube' => $youtube->isConfigured(),
            ],
            'pages' => session('facebook_pages_' . $brand->id, []),
        ]);
    }

    /** Facebook memakai koneksi Meta yang sama dengan Instagram; cukup pilih Page-nya. */
    public function facebookPages(InstagramBrand $brand, MetaClient $meta)
    {
        if (!$brand->isConnected()) {
            return back()->with('error', 'Hubungkan Instagram dulu. Facebook Page memakai koneksi Meta yang sama.');
        }

        try {
            $data = $meta->get('me/accounts', $brand->ig_access_token, ['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 50]);
        } catch (ProviderException $e) {
            return back()->with('error', $e->getMessage());
        }

        $pages = collect($data['data'] ?? [])
            ->filter(fn ($p) => filled($p['access_token'] ?? null))
            ->map(fn ($p) => ['id' => (string) $p['id'], 'name' => (string) ($p['name'] ?? $p['id']), 'instagram' => $p['instagram_business_account']['username'] ?? null])
            ->values()
            ->all();

        if ($pages === []) {
            return back()->with('error', 'Tidak ada Facebook Page yang bisa dipakai. Di pengaturan Facebook Login for Business, tambahkan aset "Facebook Pages" dan izin pages_show_list, pages_read_engagement, pages_manage_posts, lalu klik "Hubungkan ulang" Instagram.');
        }

        session(['facebook_pages_' . $brand->id => $pages]);

        return back()->with('success', 'Pilih Facebook Page yang akan dipakai.');
    }

    public function selectFacebookPage(Request $request, InstagramBrand $brand, MetaClient $meta)
    {
        $data = $request->validate(['page_id' => ['required', 'string', 'max:64']]);

        try {
            $page = $meta->get($data['page_id'], $brand->ig_access_token, ['fields' => 'id,name,access_token']);
        } catch (ProviderException $e) {
            return back()->with('error', $e->getMessage());
        }
        if (blank($page['access_token'] ?? null)) {
            return back()->with('error', 'Token Page tidak tersedia. Pastikan izin pages_manage_posts sudah diberikan.');
        }

        $this->store($brand, 'facebook', (string) $page['id'], (string) ($page['name'] ?? ''), (string) $page['access_token']);
        session()->forget('facebook_pages_' . $brand->id);

        return redirect()->route('instagram.channels', $brand)->with('success', 'Facebook Page "' . ($page['name'] ?? $page['id']) . '" terhubung.');
    }

    public function connect(InstagramBrand $brand, string $platform, ThreadsClient $threads, TikTokClient $tiktok, YouTubeClient $youtube)
    {
        $client = match ($platform) {
            'threads' => $threads,
            'tiktok' => $tiktok,
            'youtube' => $youtube,
            default => abort(404),
        };

        if (!$client->isConfigured()) {
            return back()->with('error', 'Kredensial ' . SocialAccount::labelFor($platform) . ' belum diisi di .env server. Lihat panduan di halaman ini.');
        }

        $state = Str::random(40);
        session([self::SESSION_KEY => ['state' => $state, 'brand_id' => $brand->id, 'platform' => $platform]]);

        return redirect()->away($client->authorizeUrl($state));
    }

    public function callback(Request $request, string $platform, ThreadsClient $threads, TikTokClient $tiktok, YouTubeClient $youtube)
    {
        $pending = session()->pull(self::SESSION_KEY);
        $brand = isset($pending['brand_id']) ? InstagramBrand::find($pending['brand_id']) : null;

        if (!$brand || ($pending['platform'] ?? null) !== $platform || !hash_equals((string) ($pending['state'] ?? ''), (string) $request->query('state', ''))) {
            return redirect()->route('instagram.index')->with('error', 'Sesi login tidak cocok. Buka dashboard lewat alamat yang sama dengan redirect URI, lalu coba hubungkan lagi.');
        }
        if ($request->filled('error') || !$request->filled('code')) {
            return redirect()->route('instagram.channels', $brand)->with('error', 'Login ' . SocialAccount::labelFor($platform) . ' dibatalkan atau ditolak.');
        }

        $code = (string) $request->query('code');

        try {
            match ($platform) {
                'threads' => $this->connectThreads($brand, $threads, $code),
                'tiktok' => $this->connectTikTok($brand, $tiktok, $code),
                'youtube' => $this->connectYouTube($brand, $youtube, $code),
                default => abort(404),
            };
        } catch (ProviderException $e) {
            Log::warning('Menghubungkan kanal gagal.', $e->context() + ['brand_id' => $brand->id, 'platform' => $platform]);

            return redirect()->route('instagram.channels', $brand)->with('error', $e->getMessage());
        }

        return redirect()->route('instagram.channels', $brand)->with('success', SocialAccount::labelFor($platform) . ' terhubung.');
    }

    public function toggle(Request $request, InstagramBrand $brand, SocialAccount $socialAccount)
    {
        $account = $socialAccount;
        abort_unless($account->instagram_brand_id === $brand->id, 404);
        $account->update(['default_enabled' => $request->boolean('default_enabled')]);

        return back()->with('success', $account->label() . ($account->default_enabled ? ' otomatis dicentang' : ' tidak otomatis dicentang') . ' saat posting.');
    }

    public function disconnect(InstagramBrand $brand, SocialAccount $socialAccount)
    {
        $account = $socialAccount;
        abort_unless($account->instagram_brand_id === $brand->id, 404);
        $label = $account->label();
        $account->delete();

        return back()->with('success', "{$label} diputus. Postingan yang sudah tayang tetap ada di {$label}.");
    }

    public function retry(InstagramBrand $brand, InstagramContentDraft $draft, SocialCrosspost $crosspost, CrosspostManager $manager)
    {
        abort_unless($crosspost->instagram_content_draft_id === $draft->id, 404);
        if (!in_array($crosspost->status, [SocialCrosspost::FAILED, SocialCrosspost::SKIPPED], true)) {
            return back()->with('error', 'Posting ' . $crosspost->label() . ' tidak dalam status gagal.');
        }

        $manager->retry($crosspost);

        return back()->with('success', 'Posting ke ' . $crosspost->label() . ' dicoba lagi.');
    }

    private function connectThreads(InstagramBrand $brand, ThreadsClient $threads, string $code): void
    {
        $token = $threads->exchangeCode($code);
        $this->store($brand, 'threads', $token['user_id'], $token['username'] ? '@' . $token['username'] : null, $token['access_token'], null, $token['expires_at']);
    }

    private function connectTikTok(InstagramBrand $brand, TikTokClient $tiktok, string $code): void
    {
        $token = $tiktok->exchangeCode($code);
        $user = $tiktok->userInfo($token['access_token']);
        $creator = [];
        try {
            $creator = $tiktok->creatorInfo($token['access_token']);
        } catch (ProviderException) {
            // Opsi privasi diambil ulang saat posting.
        }

        $this->store($brand, 'tiktok', $token['open_id'], isset($user['username']) ? '@' . $user['username'] : ($user['display_name'] ?? null),
            $token['access_token'], $token['refresh_token'], $token['expires_at'], $token['refresh_expires_at'],
            ['username' => $user['username'] ?? ($creator['creator_username'] ?? null), 'privacy_level_options' => $creator['privacy_level_options'] ?? []]);
    }

    private function connectYouTube(InstagramBrand $brand, YouTubeClient $youtube, string $code): void
    {
        $token = $youtube->exchangeCode($code);
        $channel = $youtube->channel($token['access_token']);
        if (empty($channel['id'])) {
            throw new ProviderException('youtube', ProviderException::AUTHENTICATION_FAILED, 'Akun Google ini belum punya channel YouTube. Login dengan akun pemilik channel.');
        }
        $existing = $brand->socialAccounts()->where('platform', 'youtube')->first();

        $this->store($brand, 'youtube', (string) $channel['id'], $channel['snippet']['title'] ?? null, $token['access_token'],
            $token['refresh_token'] ?? $existing?->refresh_token, $token['expires_at']);
    }

    private function store(InstagramBrand $brand, string $platform, string $accountId, ?string $name, string $accessToken,
        ?string $refreshToken = null, $expiresAt = null, $refreshExpiresAt = null, array $meta = []): void
    {
        $existing = $brand->socialAccounts()->where('platform', $platform)->first();

        SocialAccount::updateOrCreate(
            ['instagram_brand_id' => $brand->id, 'platform' => $platform],
            [
                'account_id' => $accountId,
                'account_name' => $name,
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_expires_at' => $expiresAt,
                'refresh_expires_at' => $refreshExpiresAt,
                'meta' => $meta ?: null,
                'default_enabled' => $existing?->default_enabled ?? true,
                'connected_by' => Auth::id(),
            ],
        );
    }
}
