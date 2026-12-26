<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;

/** Ships the logo inside emails that show it, so inboxes need no public image address. */
class EmbedMailLogo
{
    private const NAME = 'muwrid-logo.png';

    public function handle(MessageSending $event): void
    {
        if (str_contains((string) $event->message->getHtmlBody(), 'cid:'.self::NAME)) {
            $event->message->embedFromPath(resource_path('images/mail-logo.png'), self::NAME, 'image/png');
        }
    }
}
