<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\Url;
use Tests\TestCase;

class SavedItemsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Language::factory()->create(['default' => true]);
        Currency::factory()->create(['default' => true]);
        Channel::factory()->create(['default' => true]);
    }

    public function test_cart_and_favourites_are_kept_on_the_account(): void
    {
        $user = User::factory()->create();
        $first = ProductVariant::factory()->create();
        $second = ProductVariant::factory()->create();
        $this->slugFor($first->product, 'velvet-oud');

        $this->actingAs($user)
            ->putJson('/api/account/cart', ['cart' => [
                ['variant_id' => $first->id, 'quantity' => 2],
                ['variant_id' => $second->id, 'quantity' => 1],
            ]])
            ->assertOk();

        $this->actingAs($user)
            ->putJson('/api/account/wishlist', ['wishlist' => ['velvet-oud', 'no-such-product']])
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/api/account/saved')
            ->assertExactJson([
                'cart' => [
                    ['variant_id' => $first->id, 'quantity' => 2],
                    ['variant_id' => $second->id, 'quantity' => 1],
                ],
                'wishlist' => ['velvet-oud'],
            ]);

        // Replacing the cart keeps the same Lunar cart.
        $this->actingAs($user)
            ->putJson('/api/account/cart', ['cart' => [['variant_id' => $second->id, 'quantity' => 3]]])
            ->assertJsonPath('cart', [['variant_id' => $second->id, 'quantity' => 3]]);

        $this->assertSame(1, $user->carts()->count());
    }

    public function test_unknown_variants_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/account/cart', ['cart' => [['variant_id' => 999999, 'quantity' => 1]]])
            ->assertUnprocessable();
    }

    public function test_saved_items_need_a_signed_in_customer(): void
    {
        $this->getJson('/api/account/saved')->assertUnauthorized();
    }

    private function slugFor(Product $product, string $slug): void
    {
        $product->urls()->delete();

        Url::create([
            'element_type' => $product->getMorphClass(),
            'element_id' => $product->id,
            'language_id' => Language::getDefault()->id,
            'slug' => $slug,
            'default' => true,
        ]);
    }
}
