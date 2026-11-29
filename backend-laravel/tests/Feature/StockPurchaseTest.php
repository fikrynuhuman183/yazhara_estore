<?php

namespace Tests\Feature;

use App\Models\StockPurchase;
use App\Support\Availability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\Language;
use Lunar\Models\ProductVariant;
use Tests\TestCase;

class StockPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Language::factory()->create(['default' => true]);
    }

    public function test_purchases_add_stock_and_set_the_purchase_price(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => -2]);

        $this->purchase($variant, quantity: 10, cost: 6000, on: '2026-11-01');
        $this->purchase($variant, quantity: 5, cost: 6500, on: '2026-11-20');
        // Entered late, but bought earlier: the price stays at the latest purchase.
        $older = $this->purchase($variant, quantity: 3, cost: 5800, on: '2026-10-15');

        $variant->refresh();
        $this->assertSame(16, $variant->stock);
        $this->assertSame('6500.00', $variant->purchase_price);

        $older->delete();
        $this->assertSame(13, $variant->refresh()->stock);
    }

    public function test_deleting_the_latest_purchase_restores_the_previous_price(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 0]);

        $this->purchase($variant, quantity: 10, cost: 6000, on: '2026-11-01');
        $this->purchase($variant, quantity: 5, cost: 6500, on: '2026-11-20')->delete();

        $variant->refresh();
        $this->assertSame(10, $variant->stock);
        $this->assertSame('6000.00', $variant->purchase_price);
    }

    public function test_storefront_availability_follows_stock_unless_overridden(): void
    {
        $variant = ProductVariant::factory()->create(['stock' => 0]);
        $product = $variant->product;

        $this->assertSame(Availability::PRE_ORDER, Availability::of($variant));

        $variant->update(['stock' => 4]);
        $this->assertSame('in-stock', Availability::of($variant->refresh()));

        $product->forceFill(['availability' => Availability::PRE_ORDER])->save();
        $this->assertSame(Availability::PRE_ORDER, Availability::of($variant->refresh()));

        $product->forceFill(['availability' => Availability::OUT_OF_STOCK])->save();
        $this->assertSame(Availability::OUT_OF_STOCK, Availability::of($variant->refresh()));
    }

    private function purchase(ProductVariant $variant, int $quantity, int $cost, string $on): StockPurchase
    {
        return StockPurchase::create([
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'unit_cost' => $cost,
            'purchased_on' => $on,
        ]);
    }
}
