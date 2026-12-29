<?php

namespace App\Console\Commands;

use App\Models\SocialAccount;
use App\Services\Social\ThreadsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Token Threads berlaku 60 hari; diperpanjang otomatis sebelum habis.
 * (TikTok dan YouTube memperbarui token sendiri setiap kali dipakai.)
 */
class RefreshSocialTokens extends Command
{
    protected $signature = 'social:refresh-tokens';

    protected $description = 'Perpanjang token Threads yang akan kedaluwarsa';

    public function handle(ThreadsClient $threads): int
    {
        $refreshed = 0;
        SocialAccount::where('platform', 'threads')
            ->where(fn ($q) => $q->whereNull('token_expires_at')->orWhere('token_expires_at', '<=', now()->addDays(15)))
            ->each(function (SocialAccount $account) use ($threads, &$refreshed) {
                try {
                    $threads->refresh($account);
                    $refreshed++;
                } catch (\Throwable $e) {
                    Log::warning('Perpanjang token Threads gagal.', ['account_id' => $account->id, 'error' => $e->getMessage()]);
                }
            });

        $this->line("Token Threads diperpanjang: {$refreshed}");

        return self::SUCCESS;
    }
}
