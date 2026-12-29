<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * Email internal untuk tim: daftar notifikasi renewal, persetujuan, uptime, SSL, maintenance.
 */
class OpsDigestMail extends Mailable
{
    public function __construct(public Collection $alerts, public string $subjectLine)
    {
    }

    public function build()
    {
        return $this->subject($this->subjectLine)->view('emails.ops-digest', ['alerts' => $this->alerts]);
    }
}
