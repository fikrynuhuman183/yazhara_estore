<?php

namespace App\Support;

use Lunar\Models\Product;

/**
 * The Lunar product types the store relies on, matched by name. Created by
 * StoreSetupSeeder; renaming one in the admin breaks the matching here.
 */
class ProductTypes
{
    public const PERFUME = 'Perfume';

    public const COMBO = 'Combo';

    public const ALL = [self::PERFUME, self::COMBO];

    public static function is(Product $product, string $type): bool
    {
        return $product->productType?->name === $type;
    }

    public static function isCombo(Product $product): bool
    {
        return self::is($product, self::COMBO);
    }
}
