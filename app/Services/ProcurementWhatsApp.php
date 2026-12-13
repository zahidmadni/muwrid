<?php

namespace App\Services;

use App\Models\Procurement;
use App\Models\ProcurementAttempt;
use App\Models\ProcurementNotice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProcurementWhatsApp
{
    public function send(ProcurementNotice $notice, Procurement $task, object $settings): void
    {
        $cfg = config('procurement.whatsapp');
        if (! $cfg['enabled'] || $notice->attempts > $settings->max_retries) {
            $notice->update(['state' => 'stopped', 'retry_at' => null]);

            return;
        }
        $number = preg_replace('/[\s()+-]/', '', (string) $task->vendor->whatsapp);
        $number = preg_replace('/^05/', '9665', $number);
        $template = $cfg[$notice->sequence ? 'reminder' : 'new'];
        $notice->increment('attempts');
        $attempt = $notice->attemptsLog()->create(['state' => 'sending']);
        if (! preg_match('/^[1-9][0-9]{7,14}$/D', $number) || ! $template || ! $cfg['token'] ||
            ! preg_match('/^v\d+\.\d+$/D', (string) $cfg['version']) || ! ctype_digit((string) $cfg['phone_id'])) {
            $this->fail($notice, $attempt, 'missing_configuration_or_recipient', $settings, false);

            return;
        }
        try {
            $response = Http::withToken($cfg['token'])->withoutRedirecting()->connectTimeout(2)->timeout(6)
                ->post("https://graph.facebook.com/{$cfg['version']}/{$cfg['phone_id']}/messages", [
                    'messaging_product' => 'whatsapp', 'to' => $number, 'type' => 'template',
                    'template' => ['name' => $template, 'language' => ['code' => $cfg['language']],
                        'components' => [['type' => 'body', 'parameters' => app(ProcurementMessage::class)->parameters($task)]]],
                ]);
        } catch (ConnectionException) {
            $this->fail($notice, $attempt, 'connection', $settings);

            return;
        }
        $id = $response->json('messages.0.id');
        if (! $response->successful() || ! is_string($id) || ! $id) {
            $this->fail($notice, $attempt, 'http_'.$response->status(), $settings,
                $response->serverError() || in_array($response->status(), [408, 429]));

            return;
        }
        $attempt->update(['state' => 'accepted', 'message_id' => $id]);
        $notice->update(['state' => 'accepted', 'retry_at' => null]);
    }

    private function fail(ProcurementNotice $notice, ProcurementAttempt $attempt, string $error, object $settings, bool $retry = true): void
    {
        $attempt->update(['state' => 'failed', 'error' => $error]);
        $retry = $retry && $notice->attempts <= $settings->max_retries;
        $notice->update(['state' => $retry ? 'retry' : 'failed',
            'retry_at' => $retry ? now()->addMinutes(min(360, $settings->retry_minutes * (2 ** ($notice->attempts - 1)))) : null]);
    }

    public function receipt(string $id, string $state, int $code): void
    {
        if (! in_array($state, ['delivered', 'read', 'failed'], true)) {
            return;
        }
        $attempt = ProcurementAttempt::where('message_id', $id)->first();
        if (! $attempt) {
            return;
        }
        DB::transaction(function () use ($attempt, $state, $code) {
            $task = Procurement::lockForUpdate()->findOrFail($attempt->notice->procurement_id);
            $attempt->refresh();
            if ($attempt->state !== 'accepted') {
                return;
            }
            $notice = $attempt->notice;
            if ($state === 'failed') {
                $this->fail($notice, $attempt, 'provider_'.$code, app(ProcurementReminders::class)->settings(),
                    ! $task->closed_at && $task->reminders === $notice->sequence && ! in_array($code, [131026, 131047, 132000, 132001, 132015, 132016]));
            } else {
                $attempt->update(['state' => 'delivered']);
                $notice->update(['state' => 'delivered']);
            }
        });
    }
}
