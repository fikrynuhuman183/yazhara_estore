<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Six-digit codes sent by SMS to prove a customer owns a mobile number,
 * when registering ("register") and when resetting a password ("password").
 *
 * Only a hash of the code is kept, in the cache, for ten minutes. A code
 * works once and is discarded after five wrong guesses.
 */
class OneTimeCode
{
    public const RESEND_SECONDS = 60;

    private const LIFETIME_MINUTES = 10;

    private const MAX_GUESSES = 5;

    /**
     * Requests allowed per hour, so nobody can use the store to flood a
     * number or run up the SMS bill.
     */
    private const PER_PHONE_PER_HOUR = 5;

    private const PER_IP_PER_HOUR = 30;

    public function __construct(private SmsSender $sms) {}

    /**
     * @throws ValidationException When too many codes were requested, or the SMS could not be sent.
     */
    public function send(string $purpose, string $phone, string $ip): void
    {
        $this->recordRequest($phone, $ip);

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(self::LIFETIME_MINUTES);

        Cache::put(
            $this->cacheKey($purpose, $phone),
            ['hash' => $this->hash($code), 'guesses' => 0, 'expires_at' => $expiresAt->getTimestamp()],
            $expiresAt,
        );

        $brand = config('app.name');

        try {
            $this->sms->send(
                $phone,
                "Your {$brand} verification code is {$code}. It expires in ".self::LIFETIME_MINUTES.' minutes. Never share this code with anyone.',
            );
        } catch (Throwable $exception) {
            report($exception);
            Cache::forget($this->cacheKey($purpose, $phone));

            throw ValidationException::withMessages([
                'phone' => 'We could not send the code right now. Please try again in a few minutes.',
            ]);
        }
    }

    /**
     * Counts a code request against the limits without sending anything. Used
     * for password resets of unknown numbers, so they look the same as real ones.
     *
     * @throws ValidationException When too many codes were requested.
     */
    public function recordRequest(string $phone, string $ip): void
    {
        $limits = [
            "sms-wait:{$phone}" => [1, self::RESEND_SECONDS],
            "sms-phone:{$phone}" => [self::PER_PHONE_PER_HOUR, 3600],
            "sms-ip:{$ip}" => [self::PER_IP_PER_HOUR, 3600],
        ];

        foreach ($limits as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($key);
                $wait = $seconds > 90 ? ceil($seconds / 60).' minutes' : "{$seconds} seconds";

                throw ValidationException::withMessages([
                    'phone' => "Please wait {$wait} before requesting another code.",
                ]);
            }
        }

        foreach ($limits as $key => [, $decaySeconds]) {
            RateLimiter::hit($key, $decaySeconds);
        }
    }

    /**
     * True if the code is right. A correct code is used up.
     */
    public function verify(string $purpose, string $phone, string $code): bool
    {
        $key = $this->cacheKey($purpose, $phone);
        $entry = Cache::get($key);

        if (! is_array($entry)) {
            return false;
        }

        if (hash_equals($entry['hash'], $this->hash($code))) {
            Cache::forget($key);

            return true;
        }

        $entry['guesses']++;

        if ($entry['guesses'] >= self::MAX_GUESSES) {
            Cache::forget($key);
        } else {
            Cache::put($key, $entry, Carbon::createFromTimestamp($entry['expires_at']));
        }

        return false;
    }

    /**
     * @throws ValidationException When the code is wrong or has expired.
     */
    public function verifyOrFail(string $purpose, string $phone, string $code): void
    {
        if (! $this->verify($purpose, $phone, $code)) {
            throw ValidationException::withMessages([
                'code' => 'This code is incorrect or has expired. Check the SMS or request a new code.',
            ]);
        }
    }

    private function cacheKey(string $purpose, string $phone): string
    {
        return "one-time-code:{$purpose}:{$phone}";
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
