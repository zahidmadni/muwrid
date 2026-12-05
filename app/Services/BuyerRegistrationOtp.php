<?php

namespace App\Services;

use App\Mail\BuyerRegistrationCode;
use App\Models\BuyerRegistrationVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class BuyerRegistrationOtp
{
    public const LIFETIME_MINUTES = 10;

    private const RESEND_SECONDS = 60;
    private const SEND_LIMIT = 5;
    private const CODE_ATTEMPTS = 5;
    private const HOURLY_ATTEMPTS = 10;

    public function issue(User $user): string
    {
        if (! app()->environment('local', 'testing') && ! $this->canDeliver((string) config('mail.default'))) {
            Log::warning('Buyer verification requires a deliverable mail transport.');

            return 'delivery_failed';
        }

        $issued = DB::transaction(function () use ($user) {
            $owner = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $owner->is_active || ! $owner->needsRegistrationVerification()) {
                return null;
            }
            $now = now()->toImmutable();
            $challenge = BuyerRegistrationVerification::find($owner->id);
            if ($challenge && $this->resendAt($challenge)->isFuture()) {
                return null;
            }
            $challenge ??= new BuyerRegistrationVerification([
                'user_id' => $owner->id, 'send_window_at' => $now, 'attempt_window_at' => $now,
                'sends' => 0, 'attempts' => 0, 'total_attempts' => 0,
            ]);
            if ($challenge->send_window_at->addHour()->lte($now)) {
                $challenge->send_window_at = $now;
                $challenge->sends = 0;
            }

            do {
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while ($challenge->exists && hash_equals($challenge->code_digest, $this->digest($owner, $challenge->nonce, $code)));
            $nonce = bin2hex(random_bytes(16));
            $challenge->fill([
                'nonce' => $nonce, 'code_digest' => $this->digest($owner, $nonce, $code),
                'local_code' => app()->environment('local') ? $code : null,
                'expires_at' => $now->addMinutes(self::LIFETIME_MINUTES), 'sent_at' => $now,
                'sends' => $challenge->sends + 1, 'attempts' => 0,
            ])->save();

            return [$owner->email, $code];
        }, 3);

        if ($issued === null) {
            return 'resend_limited';
        }

        try {
            Mail::to($issued[0])->locale(app()->getLocale())->send(new BuyerRegistrationCode($issued[1], self::LIFETIME_MINUTES));
        } catch (Throwable $exception) {
            Log::warning('Buyer verification email delivery failed.', ['type' => $exception::class]);

            return app()->environment('local') ? 'sent' : 'delivery_failed';
        }

        return 'sent';
    }

    public function verify(User $user, string $code): string
    {
        return DB::transaction(function () use ($user, $code) {
            $owner = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $owner->is_active) {
                return 'invalid';
            }
            if (! $owner->needsRegistrationVerification()) {
                return 'verified';
            }
            $challenge = BuyerRegistrationVerification::find($owner->id);
            $now = now()->toImmutable();
            if (! $challenge || $challenge->expires_at->lte($now)) {
                return 'expired';
            }
            if ($challenge->attempt_window_at->addHour()->lte($now)) {
                $challenge->attempt_window_at = $now;
                $challenge->total_attempts = 0;
            }
            if ($challenge->total_attempts >= self::HOURLY_ATTEMPTS) {
                return 'hourly_attempts_exhausted';
            }
            if ($challenge->attempts >= self::CODE_ATTEMPTS) {
                return 'attempts_exhausted';
            }
            if (! hash_equals($challenge->code_digest, $this->digest($owner, $challenge->nonce, $code))) {
                $challenge->attempts++;
                $challenge->total_attempts++;
                $challenge->save();

                return match (true) {
                    $challenge->total_attempts >= self::HOURLY_ATTEMPTS => 'hourly_attempts_exhausted',
                    $challenge->attempts >= self::CODE_ATTEMPTS => 'attempts_exhausted',
                    default => 'invalid',
                };
            }

            $owner->forceFill(['email_verified_at' => $now])->save();
            $owner->company()->update(['trial_ends_at' => $now->addDays(14)]);
            $challenge->delete();

            return 'verified';
        }, 3);
    }

    public function state(User $user): array
    {
        $challenge = BuyerRegistrationVerification::find($user->id);
        $now = now();
        $hourlyLock = $challenge && $challenge->total_attempts >= self::HOURLY_ATTEMPTS
            && $challenge->attempt_window_at->addHour()->isFuture();
        $codeLock = $challenge && $challenge->attempts >= self::CODE_ATTEMPTS;
        $state = [
            'resendIn' => $challenge ? max(0, (int) ceil($now->diffInSeconds($this->resendAt($challenge), false))) : 0,
            'expiresIn' => $challenge ? max(0, (int) ceil($now->diffInSeconds($challenge->expires_at, false))) : 0,
            'locked' => $hourlyLock || $codeLock,
            'lockMessage' => match (true) {
                $hourlyLock => __('buyer-verification.hourly_attempts_exhausted'),
                $codeLock => __('buyer-verification.attempts_exhausted'),
                default => null,
            },
        ];

        if (app()->environment('local') && $state['expiresIn'] > 0) {
            $state['localCode'] = $challenge->local_code;
        }

        return $state;
    }

    private function resendAt(BuyerRegistrationVerification $challenge): \Carbon\CarbonImmutable
    {
        $cooldown = $challenge->sent_at->addSeconds(self::RESEND_SECONDS);
        $windowEnd = $challenge->send_window_at->addHour();
        if ($challenge->sends >= self::SEND_LIMIT && $windowEnd->gt($cooldown)) {
            return $windowEnd;
        }

        return $cooldown;
    }

    private function digest(User $user, string $nonce, string $code): string
    {
        return hash_hmac('sha256', implode('|', [$user->id, $user->email, $nonce, $code]), (string) config('app.key'));
    }

    private function canDeliver(string $mailer, array $visited = []): bool
    {
        $config = config('mail.mailers.'.$mailer);
        if (! is_array($config) || in_array($mailer, $visited, true)) {
            return false;
        }
        $transport = $config['transport'] ?? '';
        if (in_array($transport, ['failover', 'roundrobin'], true)) {
            $children = $config['mailers'] ?? [];

            return $children !== [] && collect($children)->every(fn ($child) => $this->canDeliver($child, [...$visited, $mailer]));
        }

        return in_array($transport, ['smtp', 'sendmail', 'mailgun', 'ses', 'ses-v2', 'postmark', 'resend'], true);
    }
}
