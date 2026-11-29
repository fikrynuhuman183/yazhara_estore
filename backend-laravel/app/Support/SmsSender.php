<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sends a text message through Dialog eSMS (config/sms.php).
 *
 * eSMS needs a login token, valid for about 12 hours, which is kept in the
 * cache and fetched again when it expires.
 */
class SmsSender
{
    private const TOKEN_KEY = 'esms-token';

    // Set after the login is refused, so a wrong password is not retried
    // until eSMS locks the account (it allows five attempts).
    private const LOGIN_REFUSED_KEY = 'esms-login-refused';

    // eSMS error codes meaning the token is expired or invalid.
    private const TOKEN_ERRORS = ['100', '105', '106'];

    /**
     * @param  string  $phone  A number stored as +947XXXXXXXX.
     *
     * @throws ConnectionException|RuntimeException When eSMS cannot be reached or does not accept the message.
     */
    public function send(string $phone, string $message): void
    {
        if (config('sms.driver') !== 'esms') {
            Log::info("SMS to {$phone}: {$message}");

            return;
        }

        $result = $this->createCampaign($this->token(), $phone, $message);

        if (in_array($result['errCode'] ?? null, self::TOKEN_ERRORS)) {
            Cache::forget(self::TOKEN_KEY);
            $result = $this->createCampaign($this->token(), $phone, $message);
        }

        if (($result['status'] ?? null) !== 'success') {
            $this->fail('eSMS did not send a message.', $result);
        }
    }

    /**
     * Sends one message. Not retried on a timeout: the SMS may have gone out,
     * and a retry would send it twice.
     *
     * @return array<string, mixed>
     */
    private function createCampaign(string $token, string $phone, string $message): array
    {
        $config = config('sms.esms');

        return (array) $this->request()
            ->withToken($token)
            ->post($config['send_url'], array_filter([
                // eSMS takes the 9 digits after 0 or 94: 771234567.
                'msisdn' => [['mobile' => substr($phone, 3)]],
                'message' => $message,
                'sourceAddress' => $config['source_address'],
                'transaction_id' => $this->transactionId(),
                'payment_method' => $config['payment_method'],
            ], fn ($value) => $value !== null && $value !== ''))
            ->json();
    }

    private function token(): string
    {
        if ($token = Cache::get(self::TOKEN_KEY)) {
            return $token;
        }

        if (Cache::has(self::LOGIN_REFUSED_KEY)) {
            throw new RuntimeException('eSMS login is paused after it was refused. Check ESMS_USERNAME and ESMS_PASSWORD.');
        }

        $config = config('sms.esms');

        $result = (array) $this->request()
            ->post($config['login_url'], [
                'username' => $config['username'],
                'password' => $config['password'],
            ])
            ->json();

        if (($result['status'] ?? null) !== 'success' || empty($result['token'])) {
            // 115: wrong username or password, 116: account locked.
            if (in_array((string) ($result['errCode'] ?? ''), ['115', '116'])) {
                Cache::put(self::LOGIN_REFUSED_KEY, true, now()->addMinutes(30));
            }

            $this->fail('eSMS refused the login.', $result);
        }

        // Renewed 10 minutes early, so a token never expires mid-request.
        $lifetime = max(60, (int) ($result['expiration'] ?? 43200) - 600);
        Cache::put(self::TOKEN_KEY, $result['token'], $lifetime);

        return $result['token'];
    }

    /**
     * A new number for every message, as eSMS requires (at most 18 digits).
     */
    private function transactionId(): int
    {
        return (int) (floor(microtime(true) * 1000) * 1000) + random_int(0, 999);
    }

    private function request(): PendingRequest
    {
        return Http::acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function fail(string $problem, array $result): never
    {
        $context = [
            'error_code' => $result['errCode'] ?? null,
            'comment' => $result['comment'] ?? null,
        ];

        Log::warning($problem, $context);

        throw new RuntimeException("{$problem} Error {$context['error_code']}: {$context['comment']}");
    }
}
