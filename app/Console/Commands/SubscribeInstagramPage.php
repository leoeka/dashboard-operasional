<?php

namespace App\Console\Commands;

use App\Models\InstagramBrand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Mendaftarkan Facebook Page yang tersambung ke akun Instagram brand agar
 * meneruskan pesan ke app Meta ini (subscribed_apps). Tanpa langganan ini Meta
 * bisa menolak balasan DM dengan "(#10) This message is sent outside of allowed window".
 *
 * php artisan instagram:subscribe-page {brand_id}            -> daftarkan lalu tampilkan status
 * php artisan instagram:subscribe-page {brand_id} --check    -> hanya tampilkan status
 *
 * Token Page perlu izin pages_manage_metadata. Token tidak pernah ditampilkan.
 */
class SubscribeInstagramPage extends Command
{
    protected $signature = 'instagram:subscribe-page {brand : ID brand Instagram}
        {--fields=feed : Kolom langganan Page, dipisah koma (pesan Instagram tidak butuh kolom messages milik Messenger)}
        {--check : Hanya tampilkan langganan yang ada, tanpa mengubah}';

    protected $description = 'Daftarkan Facebook Page brand ke app Meta untuk pesan Instagram (subscribed_apps)';

    public function handle(): int
    {
        $brand = InstagramBrand::find($this->argument('brand'));
        $page = $brand?->socialAccount('facebook');

        if (!$page || blank($page->account_id) || blank($page->access_token)) {
            $this->error('Facebook Page belum terhubung untuk brand ini. Hubungkan dulu di halaman Kanal posting.');

            return self::FAILURE;
        }

        $version = config('services.meta.graph_version', 'v26.0');
        $url = "https://graph.facebook.com/{$version}/{$page->account_id}/subscribed_apps";
        $token = $page->access_token;
        $ok = true;

        if (!$this->option('check')) {
            $response = Http::asForm()->timeout(20)->post($url, [
                'subscribed_fields' => (string) $this->option('fields'),
                'access_token' => $token,
            ]);
            $ok = $response->successful() && ($response->json('success') === true);
            $this->line('== daftarkan Page ' . $page->account_name . ' (' . $page->account_id . ')');
            $this->line($this->clean($response->body(), $token));
            $this->newLine();
        }

        $response = Http::timeout(20)->get($url, ['access_token' => $token]);
        $this->line('== langganan saat ini');
        $this->line($this->clean($response->body(), $token));

        if (!$ok) {
            $this->newLine();
            $this->warn('Pendaftaran gagal. Bila pesannya menyebut izin (pages_manage_metadata), tambahkan izin itu di konfigurasi Facebook Login for Business lalu hubungkan ulang Facebook Page di halaman Kanal posting.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function clean(string $text, string $token): string
    {
        $text = preg_replace('/access_token=[^&"\s]+/', 'access_token=***', $text);

        return mb_strimwidth(str_replace($token, '***', (string) $text), 0, 1500, '…');
    }
}
