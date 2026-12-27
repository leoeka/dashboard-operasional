<?php

namespace App\Console\Commands;

use App\Jobs\PublishInstagramDraftJob;
use App\Models\InstagramContentDraft;
use Illuminate\Console\Command;

/**
 * Dijalankan scheduler setiap menit: draf terjadwal yang sudah waktunya
 * dimasukkan ke antrean posting. Jobnya sendiri dikerjakan queue worker.
 */
class PublishScheduledInstagramPosts extends Command
{
    protected $signature = 'instagram:publish-scheduled';

    protected $description = 'Masukkan draf Instagram terjadwal yang sudah waktunya ke antrean posting';

    public function handle(): int
    {
        $due = InstagramContentDraft::query()
            ->where('publish_status', InstagramContentDraft::PUBLISH_SCHEDULED)
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($due as $draft) {
            // Update bersyarat: kalau dua scheduler berjalan bersamaan, hanya satu yang menang.
            $claimed = InstagramContentDraft::whereKey($draft->id)
                ->where('publish_status', InstagramContentDraft::PUBLISH_SCHEDULED)
                ->update(['publish_status' => InstagramContentDraft::PUBLISH_QUEUED]);

            if ($claimed === 1) {
                PublishInstagramDraftJob::dispatch($draft->fresh());
                $this->line("Draf #{$draft->id} masuk antrean posting.");
            }
        }

        return self::SUCCESS;
    }
}
