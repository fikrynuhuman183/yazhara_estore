<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Availability;
use App\Support\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\Channel;
use Lunar\Models\Country;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Order;
use Lunar\Models\Price;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array{phone: string, message: string}> */
    private array $texts = [];

    protected function setUp(): void
    {
        parent::setUp();

        Language::factory()->create(['default' => true]);
        Currency::factory()->create(['code' => 'LKR', 'default' => true, 'decimal_places' => 2, 'exchange_rate' => 1]);
        Channel::factory()->create(['default' => true]);
        TaxClass::factory()->create(['default' => true]);
        TaxZone::factory()->create(['default' => true]);
        Country::factory()->create(['iso2' => 'LK']);

        $this->mock(SmsSender::class)
            ->shouldReceive('send')
            ->andReturnUsing(function (string $phone, string $message): void {
                $this->texts[] = ['phone' => $phone, 'message' => $message];
            });
    }

    public function test_cash_on_delivery_order_is_placed_with_an_invoice_number(): void
    {
        $user = User::factory()->create(['phone' => '+94771234567']);
        $variant = $this->variant(price: 2500, stock: 5);

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $this->orderDetails([['variant_id' => $variant->id, 'quantity' => 2]]))
            ->assertCreated()
            ->assertJsonPath('sub_total', 5000)
            ->assertJsonPath('delivery', 200)
            ->assertJsonPath('total', 5200)
            ->assertJsonPath('lines.0.quantity', 2)
            ->assertJsonPath('address.postcode', '00300');

        $order = Order::sole();
        $this->assertSame('cash-on-delivery', $order->status);
        $this->assertNotNull($order->placed_at);
        $this->assertSame($order->reference, $response->json('reference'));
        $this->assertMatchesRegularExpression('/^YAZ-\d{6}$/', $order->reference);
        $this->assertSame(3, $variant->refresh()->stock);

        $this->assertCount(1, $this->texts);
        $this->assertSame('+94771234567', $this->texts[0]['phone']);
        $this->assertStringContainsString($order->reference, $this->texts[0]['message']);
        $this->assertStringContainsString('LKR 5,200.00', $this->texts[0]['message']);

        // The ordered cart is closed; the next cart starts empty.
        $this->actingAs($user)->getJson('/api/account/saved')->assertJsonPath('cart', []);
    }

    public function test_delivery_is_cheaper_on_the_first_order_only(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(price: 2500, stock: 5);
        $order = fn () => $this->actingAs($user)
            ->postJson('/api/orders', $this->orderDetails([['variant_id' => $variant->id, 'quantity' => 1]]))
            ->assertCreated();

        $this->actingAs($user)->getJson('/api/account')->assertJsonPath('customer.first_order', true);
        $order()->assertJsonPath('delivery', 200);

        // A cancelled first order does not use up the lower charge.
        Order::sole()->update(['status' => 'cancelled']);
        $order()->assertJsonPath('delivery', 200);

        $this->actingAs($user)->getJson('/api/account')->assertJsonPath('customer.first_order', false);
        $order()->assertJsonPath('delivery', 400)->assertJsonPath('total', 2900);
    }

    public function test_zero_stock_is_sold_as_a_pre_order_and_goes_below_zero(): void
    {
        $variant = $this->variant(price: 2500, stock: 1);

        $this->actingAs(User::factory()->create())
            ->postJson('/api/orders', $this->orderDetails([['variant_id' => $variant->id, 'quantity' => 3]]))
            ->assertCreated();

        $this->assertSame(-2, $variant->refresh()->stock);
    }

    public function test_out_of_stock_products_are_refused(): void
    {
        $variant = $this->variant(price: 2500, stock: 5);
        $variant->product->forceFill(['availability' => Availability::OUT_OF_STOCK])->save();

        $this->actingAs(User::factory()->create())
            ->postJson('/api/orders', $this->orderDetails([['variant_id' => $variant->id, 'quantity' => 1]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(5, $variant->refresh()->stock);
        $this->assertSame([], $this->texts);
    }

    public function test_cancelling_an_order_puts_its_bottles_back(): void
    {
        $variant = $this->variant(price: 2500, stock: 5);

        $this->actingAs(User::factory()->create())
            ->postJson('/api/orders', $this->orderDetails([['variant_id' => $variant->id, 'quantity' => 2]]))
            ->assertCreated();
        $this->assertSame(3, $variant->refresh()->stock);

        Order::sole()->update(['status' => 'cancelled']);
        $this->assertSame(5, $variant->refresh()->stock);

        // Un-cancelling takes the bottles again.
        Order::sole()->update(['status' => 'dispatched']);
        $this->assertSame(3, $variant->refresh()->stock);
    }

    public function test_orders_need_a_signed_in_customer(): void
    {
        $this->postJson('/api/orders', [])->assertUnauthorized();
    }

    private function variant(int $price, int $stock): ProductVariant
    {
        $variant = ProductVariant::factory()->create([
            'stock' => $stock,
            'purchasable' => 'always',
            // The factory's own tax class adds a 20% rate; the store has no tax.
            'tax_class_id' => TaxClass::getDefault()->id,
        ]);

        Price::factory()->create([
            'priceable_type' => $variant->getMorphClass(),
            'priceable_id' => $variant->id,
            'currency_id' => Currency::getDefault()->id,
            'price' => $price * 100,
            'min_quantity' => 1,
        ]);

        return $variant;
    }

    /**
     * @param  array<int, array{variant_id: int, quantity: int}>  $cart
     * @return array<string, mixed>
     */
    private function orderDetails(array $cart): array
    {
        return [
            'cart' => $cart,
            'name' => 'Nimal Perera',
            'address_line_1' => '12 Galle Road',
            'city' => 'Colombo 3',
            'district' => 'Colombo',
            'postcode' => '00300',
        ];
    }
}
