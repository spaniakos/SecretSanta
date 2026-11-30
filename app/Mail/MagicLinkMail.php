<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

final class MagicLinkMail extends Mailable
{
    public function __construct(public string $token) {}

    public function build(): self
    {
        return $this->subject(__('Your Secret Santa magic link'))->view('mail.magic');
    }
}
