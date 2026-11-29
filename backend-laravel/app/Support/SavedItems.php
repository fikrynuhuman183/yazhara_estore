<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Lunar\Models\Cart;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\Url;

/**
 * A signed-in customer's cart and favourites, so they follow the customer
 * between devices. The cart is a Lunar cart (ready for checkout later), with
 * one line per product variant; favourites are products in wishlist_items.
 *
 * The storefront identifies variants by id and products by URL slug.
 */
class SavedItems
{
    /**
     * @return array{cart: array<int, array{variant_id: int, quantity: int}>, wishlist: array<int, string>}
     */
    public function present(User $user): array
    {
        $cart = $this->activeCart($user);

        return [
            'cart' => $cart
                ? $cart->lines
                    ->where('purchasable_type', (new ProductVariant)->getMorphClass())
                    ->map(fn ($line) => ['variant_id' => (int) $line->purchasable_id, 'quantity' => (int) $line->quantity])
                    ->values()
                    ->all()
                : [],
            'wishlist' => $user->wishlistItems()
                ->with('product.defaultUrl')
                ->orderBy('id')
                ->get()
                ->map(fn ($item) => $item->product?->defaultUrl?->slug)
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * Replaces the cart's lines, returning the cart (none if it stays empty).
     *
     * @param  array<int, array{variant_id: int, quantity: int}>  $lines
     */
    public function replaceCart(User $user, array $lines): ?Cart
    {
        $cart = $this->activeCart($user);

        if (! $cart && $lines === []) {
            return null;
        }

        $quantities = [];
        foreach ($lines as $line) {
            $quantities[$line['variant_id']] = ($quantities[$line['variant_id']] ?? 0) + $line['quantity'];
        }

        return DB::transaction(function () use ($user, $cart, $quantities): Cart {
            $cart ??= Cart::create([
                'user_id' => $user->id,
                'customer_id' => $user->latestCustomer()?->id,
                'currency_id' => Currency::getDefault()->id,
                'channel_id' => Channel::getDefault()->id,
            ]);

            $cart->lines()->delete();

            foreach ($quantities as $variantId => $quantity) {
                $cart->lines()->create([
                    'purchasable_type' => (new ProductVariant)->getMorphClass(),
                    'purchasable_id' => $variantId,
                    'quantity' => min($quantity, 99),
                ]);
            }

            $cart->touch();

            return $cart;
        });
    }

    /**
     * Replaces the favourites, keeping the given order. Unknown slugs are skipped.
     *
     * @param  array<int, string>  $slugs
     */
    public function replaceWishlist(User $user, array $slugs): void
    {
        $productIds = Url::query()
            ->where('element_type', (new Product)->getMorphClass())
            ->whereIn('slug', $slugs)
            ->pluck('element_id', 'slug');

        DB::transaction(function () use ($user, $slugs, $productIds) {
            $user->wishlistItems()->delete();

            collect($slugs)
                ->map(fn (string $slug) => $productIds[$slug] ?? null)
                ->filter()
                ->unique()
                ->each(fn (int $productId) => $user->wishlistItems()->create(['product_id' => $productId]));
        });
    }

    /**
     * The customer's open cart: not merged, completed or turned into a placed order.
     */
    private function activeCart(User $user): ?Cart
    {
        return $user->carts()
            ->unmerged()
            ->active()
            ->whereNull('completed_at')
            ->with('lines')
            ->latest('id')
            ->first();
    }
}
