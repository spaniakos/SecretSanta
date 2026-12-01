<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

final class MagicLinkMail extends Mailable
{
    public function __construct(public string $token, public ?int $groupId = null, public string $purpose = 'login') {}

    public function build(): self
    {
        return $this->subject(__(match ($this->purpose) {
            'invitation' => 'You are invited to Secret Santa',
            'draw' => 'Your Secret Santa draw is ready',
            'reminder' => 'Please confirm your Secret Santa participation',
            default => 'Your Secret Santa magic link',
        }))->view('mail.magic');
    }
}
