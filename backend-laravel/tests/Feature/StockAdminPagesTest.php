<?php

namespace Tests\Feature;

use App\Filament\Pages\Product\ManageProductStock;
use App\Support\Availability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Lunar\Admin\Models\Staff;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\ProductVariant;
use Tests\TestCase;

class StockAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchases_list_and_product_stock_page_open(): void
    {
        Language::factory()->create(['default' => true]);
        Currency::factory()->create(['default' => true]);
        $variant = ProductVariant::factory()->create(['stock' => 3, 'purchase_price' => 6000]);
        $this->actingAs(Staff::factory()->create(['admin' => true]), 'staff');

        $this->get(route('filament.lunar.resources.stock-purchases.index'))->assertOk()->assertSee('Add purchase');
        $this->get(route('filament.lunar.resources.products.stock', $variant->product))
            ->assertOk()
            ->assertSee('Shown on the website')
            ->assertSee('Pre-order');
    }

    public function test_stock_page_shows_and_saves_the_chosen_availability(): void
    {
        Language::factory()->create(['default' => true]);
        Currency::factory()->create(['default' => true]);
        $product = ProductVariant::factory()->create()->product;
        $product->forceFill(['availability' => Availability::OUT_OF_STOCK])->save();
        $this->actingAs(Staff::factory()->create(['admin' => true]), 'staff');

        Livewire::test(ManageProductStock::class, ['record' => $product->getRouteKey()])
            ->assertSchemaStateSet(['availability' => Availability::OUT_OF_STOCK])
            ->fillForm(['availability' => Availability::PRE_ORDER])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(Availability::PRE_ORDER, $product->refresh()->availability);
    }
}
