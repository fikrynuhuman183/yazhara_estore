<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\Address;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{phone: string, message: string}> */
    private array $texts = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['localhost:5173']]);

        $this->mock(SmsSender::class)
            ->shouldReceive('send')
            ->andReturnUsing(function (string $phone, string $message): void {
                $this->texts[] = ['phone' => $phone, 'message' => $message];
            });
    }

    public function test_customer_registers_with_the_code_sent_by_sms(): void
    {
        $this->storefront()->postJson('/api/auth/register/code', $this->details())
            ->assertOk()
            ->assertJson(['resend_in' => 60]);

        $this->assertSame('+94771234567', $this->texts[0]['phone']);

        $this->storefront()->postJson('/api/auth/register', [...$this->details(), 'code' => $this->lastCode()])
            ->assertCreated()
            ->assertJsonPath('customer.phone', '+94771234567')
            ->assertJsonPath('customer.address.district', 'Colombo');

        $user = User::where('phone', '+94771234567')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame('Perera', $user->latestCustomer()->last_name);
        $this->assertSame(1, Address::where('city', 'Dehiwala')->count());
    }

    public function test_registration_fails_with_a_wrong_code(): void
    {
        $this->storefront()->postJson('/api/auth/register/code', $this->details())->assertOk();

        $wrongCode = $this->lastCode() === '111111' ? '222222' : '111111';

        $this->storefront()->postJson('/api/auth/register', [...$this->details(), 'code' => $wrongCode])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_a_registered_number_gets_no_code(): void
    {
        User::factory()->create(['phone' => '+94771234567']);

        $this->storefront()->postJson('/api/auth/register/code', $this->details())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertSame([], $this->texts);
    }

    public function test_codes_cannot_be_requested_again_within_a_minute(): void
    {
        $this->storefront()->postJson('/api/auth/register/code', $this->details())->assertOk();

        $this->storefront()->postJson('/api/auth/register/code', $this->details())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->assertCount(1, $this->texts);
    }

    public function test_customer_signs_in_with_any_common_mobile_format(): void
    {
        $user = User::factory()->create(['phone' => '+94771234567', 'password' => 'secret-pass']);

        $this->storefront()->postJson('/api/auth/login', ['phone' => '077 123 4567', 'password' => 'wrong-pass'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->storefront()->postJson('/api/auth/login', ['phone' => '077 123 4567', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('customer.phone', '+94771234567');

        $this->assertAuthenticatedAs($user);
    }

    public function test_customer_resets_the_password_with_an_sms_code(): void
    {
        $user = User::factory()->create(['phone' => '+94771234567', 'password' => 'old-password']);

        $this->storefront()->postJson('/api/auth/password/code', ['phone' => '0771234567'])->assertOk();

        $this->storefront()->postJson('/api/auth/password/reset', [
            'phone' => '0771234567',
            'code' => $this->lastCode(),
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(password_verify('new-password', $user->fresh()->password));
    }

    public function test_password_reset_for_an_unknown_number_sends_nothing(): void
    {
        $this->storefront()->postJson('/api/auth/password/code', ['phone' => '0771234567'])->assertOk();

        $this->assertSame([], $this->texts);
    }

    public function test_account_details_need_a_signed_in_customer(): void
    {
        $this->storefront()->getJson('/api/account')->assertUnauthorized();
    }

    /**
     * Requests made the way the storefront makes them, so they get a session.
     */
    public function test_requests_from_other_sites_are_refused_before_sending_a_code(): void
    {
        $this->withHeader('Origin', 'https://elsewhere.example')
            ->postJson('/api/auth/register/code', $this->details())
            ->assertForbidden();

        $this->assertSame([], $this->texts);
    }

    private function storefront(): static
    {
        return $this->withHeader('Origin', 'http://localhost:5173');
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->texts)['message'], $matches);

        return $matches[1];
    }

    /**
     * @return array<string, mixed>
     */
    private function details(): array
    {
        return [
            'name' => 'Nimal Perera',
            'phone' => '077 123 4567',
            'email' => '',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'address_line_1' => '12 Galle Road',
            'address_line_2' => '',
            'city' => 'Dehiwala',
            'district' => 'Colombo',
            'terms' => true,
        ];
    }
}
