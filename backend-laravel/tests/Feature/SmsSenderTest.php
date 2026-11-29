<?php

namespace Tests\Feature;

use App\Support\SmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SmsSenderTest extends TestCase
{
    private const LOGIN_URL = 'https://esms.dialog.lk/api/v2/user/login';

    private const SEND_URL = 'https://e-sms.dialog.lk/api/v2/sms';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'sms.driver' => 'esms',
            'sms.esms.username' => 'elvora-user',
            'sms.esms.password' => 'secret',
            'sms.esms.source_address' => 'Elvora',
            'sms.esms.payment_method' => 0,
            'sms.esms.login_url' => self::LOGIN_URL,
            'sms.esms.send_url' => self::SEND_URL,
        ]);
    }

    public function test_it_logs_in_once_and_sends_with_the_mask(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['status' => 'success', 'token' => 'token-1', 'expiration' => 43200, 'errCode' => '']),
            self::SEND_URL => Http::response(['status' => 'success', 'comment' => 'Campaign Created', 'errCode' => '']),
        ]);

        $sender = app(SmsSender::class);
        $sender->send('+94771234567', 'First');
        $sender->send('+94771234567', 'Second');

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->url() === self::LOGIN_URL
            && $request['username'] === 'elvora-user'
            && $request['password'] === 'secret');
        Http::assertSent(fn (Request $request) => $request->url() === self::SEND_URL
            && $request->hasHeader('Authorization', 'Bearer token-1')
            && $request['msisdn'] === [['mobile' => '771234567']]
            && $request['sourceAddress'] === 'Elvora'
            && $request['message'] === 'First'
            && $request['payment_method'] === 0
            && is_int($request['transaction_id']));
    }

    public function test_an_expired_token_is_renewed_and_the_message_sent_again(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::sequence()
                ->push(['status' => 'success', 'token' => 'old', 'expiration' => 43200])
                ->push(['status' => 'success', 'token' => 'new', 'expiration' => 43200]),
            self::SEND_URL => Http::sequence()
                ->push(['status' => 'failed', 'comment' => 'Invalid Token', 'errCode' => '100'], 401)
                ->push(['status' => 'success', 'errCode' => '']),
        ]);

        app(SmsSender::class)->send('+94771234567', 'Hello');

        Http::assertSent(fn (Request $request) => $request->url() === self::SEND_URL
            && $request->hasHeader('Authorization', 'Bearer new'));
    }

    public function test_a_refused_login_is_not_retried(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['status' => 'failed', 'comment' => 'Username or password invalid', 'errCode' => '115'], 401),
        ]);

        $sender = app(SmsSender::class);

        foreach ([1, 2] as $attempt) {
            try {
                $sender->send('+94771234567', 'Hello');
                $this->fail('The message should not have been sent.');
            } catch (RuntimeException) {
            }
        }

        Http::assertSentCount(1);
    }

    public function test_a_rejected_message_throws(): void
    {
        Http::fake([
            self::LOGIN_URL => Http::response(['status' => 'success', 'token' => 'token-1', 'expiration' => 43200]),
            self::SEND_URL => Http::response(['status' => 'failed', 'comment' => 'Not enough wallet balance', 'errCode' => '114']),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Error 114');

        app(SmsSender::class)->send('+94771234567', 'Hello');
    }
}
