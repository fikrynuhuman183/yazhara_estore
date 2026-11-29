<?php

namespace App\Support;

use Lunar\Models\ProductVariant;

/**
 * What the storefront shows for a product. Staff pick a setting per product;
 * "Available" follows stock, so a size at zero stock shows as a pre-order.
 */
class Availability
{
    public const AVAILABLE = 'available';

    public const PRE_ORDER = 'pre-order';

    public const OUT_OF_STOCK = 'out-of-stock';

    public const OPTIONS = [
        self::AVAILABLE => 'Available',
        self::PRE_ORDER => 'Pre-order',
        self::OUT_OF_STOCK => 'Out of stock',
    ];

    /** "in-stock", "pre-order" or "out-of-stock", as the storefront shows a size. */
    public static function of(ProductVariant $variant): string
    {
        return match ($variant->product?->availability) {
            self::OUT_OF_STOCK => self::OUT_OF_STOCK,
            self::PRE_ORDER => self::PRE_ORDER,
            default => $variant->stock > 0 ? 'in-stock' : self::PRE_ORDER,
        };
    }
}
