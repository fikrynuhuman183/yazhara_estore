<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Lunar\Base\ShippingModifier;
use Lunar\DataTypes\Price;
use Lunar\DataTypes\ShippingOption;
use Lunar\Facades\ShippingManifest;
use Lunar\Models\Contracts\Cart;
use Lunar\Models\Order;
use Lunar\Models\TaxClass;

/**
 * The cash on delivery charge, the same everywhere in Sri Lanka: less on a
 * customer's first order. Keep in step with POLICY in the storefront's
 * src/lib/business.js. Each order keeps the charge it was placed with.
 */
class DeliveryCharge extends ShippingModifier
{
    public const IDENTIFIER = 'delivery';

    public const FIRST_ORDER_FEE = 200;

    public const FEE = 400;

    public function handle(Cart $cart, Closure $next)
    {
        $fee = self::isFirstOrder($cart->user_id) ? self::FIRST_ORDER_FEE : self::FEE;

        ShippingManifest::addOption(new ShippingOption(
            name: 'Delivery',
            description: 'Cash on delivery within Sri Lanka',
            identifier: self::IDENTIFIER,
            price: new Price((int) round($fee * $cart->currency->factor), $cart->currency, 1),
            taxClass: TaxClass::getDefault(),
        ));

        return $next($cart);
    }

    /**
     * True until the customer has a placed order; cancelled orders don't count.
     */
    public static function isFirstOrder(User|int|null $user): bool
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $userId === null || ! Order::where('user_id', $userId)
            ->whereNotNull('placed_at')
            ->where('status', '!=', 'cancelled')
            ->exists();
    }
}
