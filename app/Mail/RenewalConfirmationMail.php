<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/**
 * Email konfirmasi ke klien setelah pembayaran diterima / layanan diperpanjang (REN-03).
 * Teksnya diperiksa dan bisa diedit admin sebelum dikirim.
 */
class RenewalConfirmationMail extends Mailable
{
    public function __construct(public string $subjectLine, public string $body, public string $clientName)
    {
    }

    public function build()
    {
        return $this->subject($this->subjectLine)->view('emails.renewal-confirmation', [
            'body' => $this->body,
            'clientName' => $this->clientName,
        ]);
    }
}
