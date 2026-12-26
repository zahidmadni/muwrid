<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SubscriptionPackageCode extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly string $companyName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('subscriptions.package_code_subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.subscription-package-code');
    }
}
