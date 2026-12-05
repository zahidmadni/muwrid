<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BuyerRegistrationCode extends Mailable
{
    public function __construct(private readonly string $code, private readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('buyer-verification.email_subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.buyer-registration-code', with: ['code' => $this->code, 'minutes' => $this->minutes]);
    }
}
