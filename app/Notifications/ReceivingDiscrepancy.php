<?php

namespace App\Notifications;

use App\Models\ReceivingNote;
use Illuminate\Notifications\Notification;

/** A completed GRN counted damaged, wrong, missing or extra units. */
class ReceivingDiscrepancy extends Notification
{
    public function __construct(private ReceivingNote $note) {}

    public function via(object $recipient): array
    {
        return ['database'];
    }

    public function toDatabase(object $recipient): array
    {
        $lines = $this->note->lines;

        return ['receiving_note_id' => $this->note->id, 'title' => $this->note->number, 'event' => 'discrepancy',
            'pickup' => $this->note->pickup?->number,
            'damaged' => (int) $lines->sum('damaged'), 'incorrect' => (int) $lines->sum('incorrect'),
            'missing' => (int) $lines->sum('missing'), 'excess' => (int) $lines->sum('excess')];
    }
}
