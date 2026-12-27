<?php

namespace App\Http\Controllers;

use App\Exceptions\ProviderException;
use App\Models\InstagramBrand;
use App\Services\Instagram\InstagramInsights;
use App\Services\Instagram\MetaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Instagram Studio tahap 2: menghubungkan akun Instagram brand lewat
 * Meta (Unified login) dan menampilkan statistik akun.
 *
 * Password Instagram tidak pernah melewati sistem ini: pengguna login di
 * halaman Meta, sistem hanya menerima token.
 */
class InstagramConnectController extends Controller
{
    private const SESSION_KEY = 'instagram_oauth';

    public function connect(InstagramBrand $brand, MetaClient $meta)
    {
        $state = Str::random(40);
        session([self::SESSION_KEY => ['state' => $state, 'brand_id' => $brand->id]]);

        try {
            return redirect()->away($meta->authorizeUrl($state));
        } catch (ProviderException $e) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', $e->getMessage());
        }
    }

    public function callback(Request $request, MetaClient $meta, InstagramInsights $insights)
    {
        $pending = session()->pull(self::SESSION_KEY);
        $brand = isset($pending['brand_id']) ? InstagramBrand::find($pending['brand_id']) : null;

        if (!$brand || !hash_equals((string) ($pending['state'] ?? ''), (string) $request->query('state', ''))) {
            return redirect()->route('instagram.index')->with('error',
                'Sesi menghubungkan Instagram tidak cocok. Buka dashboard lewat alamat yang sama dengan META_REDIRECT_URI (alamat ngrok), lalu klik "Hubungkan Instagram" lagi.');
        }

        if ($request->filled('error') || !$request->filled('code')) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', 'Menghubungkan Instagram dibatalkan atau ditolak di halaman Meta.');
        }

        try {
            $token = $meta->exchangeCode((string) $request->query('code'));
            $accounts = $meta->assignedAccounts($token['access_token']);
        } catch (ProviderException $e) {
            Log::warning('Instagram connect gagal.', $e->context() + ['brand_id' => $brand->id]);

            return redirect()->route('instagram.brands.show', $brand)->with('error', $e->getMessage());
        }

        if ($accounts === []) {
            return redirect()->route('instagram.brands.show', $brand)->with('error',
                'Login berhasil, tetapi tidak ada akun Instagram yang dipilih. Ulangi dan pilih akun Instagram brand ini di halaman Meta.');
        }

        // Pilih akun yang username-nya sama dengan profil brand; kalau tidak ada, akun pertama.
        $wanted = strtolower(ltrim((string) $brand->instagram_username, '@'));
        $account = collect($accounts)->first(fn ($a) => $wanted !== '' && strtolower((string) $a['username']) === $wanted) ?? $accounts[0];

        $insights->forget($brand);
        $brand->connectInstagram($account['id'], $account['username'], $token['access_token'], $token['expires_at'], Auth::id());

        $message = 'Instagram @' . ($account['username'] ?? $account['id']) . ' terhubung.';
        if ($wanted !== '' && strtolower((string) $account['username']) !== $wanted) {
            $message .= ' Perhatian: akun ini berbeda dengan username di profil brand (@' . $wanted . ').';
        }

        return redirect()->route('instagram.insights', $brand)->with('success', $message);
    }

    public function disconnect(InstagramBrand $brand, InstagramInsights $insights)
    {
        $insights->forget($brand);
        $brand->disconnectInstagram();

        return redirect()->route('instagram.brands.show', $brand)->with('success', 'Koneksi Instagram diputus. Token sudah dihapus dari sistem.');
    }

    public function insights(Request $request, InstagramBrand $brand, InstagramInsights $insights)
    {
        if (!$brand->isConnected()) {
            return redirect()->route('instagram.brands.show', $brand)->with('error', 'Hubungkan akun Instagram brand ini dulu.');
        }

        $overview = null;
        $error = null;

        try {
            $overview = $insights->overview($brand, $request->boolean('refresh'));
        } catch (ProviderException $e) {
            Log::warning('Instagram insights gagal.', $e->context() + ['brand_id' => $brand->id]);
            $error = $e->getMessage();
        }

        $outliers = $overview ? app(\App\Services\Instagram\ContentQuality::class)->outliers($overview['media']) : null;

        return view('instagram.insights', compact('brand', 'overview', 'error', 'outliers'));
    }
}
