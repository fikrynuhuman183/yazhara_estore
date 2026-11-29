<?php

namespace Database\Seeders;

use App\Support\ProductTypes;
use Illuminate\Database\Seeder;
use Lunar\Models\Attribute;
use Lunar\Models\Currency;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductType;
use Lunar\Models\Tag;

/**
 * Store-wide settings for Yazhara. Run after `php artisan lunar:install`.
 * Safe to run again: existing records are kept.
 */
class StoreSetupSeeder extends Seeder
{
    // Values of the shared "Size" option; more can be added in the admin.
    public const SIZES = ['5ml', '6ml', '10ml', '15ml'];

    // Tags the storefront reads (stored uppercase by Lunar).
    public const TAGS = ['BEST-SELLER', 'FEATURED'];

    public function run(): void
    {
        $this->currency();
        $this->productTypes();
        $this->sizeOption();

        foreach (self::TAGS as $tag) {
            Tag::firstOrCreate(['value' => $tag]);
        }
    }

    // The storefront prices everything in Sri Lankan rupees.
    private function currency(): void
    {
        Currency::where('code', '!=', 'LKR')->update(['default' => false]);

        Currency::updateOrCreate(
            ['code' => 'LKR'],
            [
                'name' => 'Sri Lankan Rupee',
                'exchange_rate' => 1,
                'decimal_places' => 2,
                'default' => true,
                'enabled' => true,
            ],
        );
    }

    private function productTypes(): void
    {
        // lunar:install creates a "Stock" type; it becomes "Perfume".
        if (! ProductType::where('name', ProductTypes::PERFUME)->exists()) {
            ProductType::where('name', 'Stock')->update(['name' => ProductTypes::PERFUME]);
        }

        $attributeIds = Attribute::where('attribute_type', Product::morphName())->pluck('id');

        foreach (ProductTypes::ALL as $name) {
            $type = ProductType::firstOrCreate(['name' => $name]);
            $type->mappedAttributes()->syncWithoutDetaching($attributeIds);
        }
    }

    private function sizeOption(): void
    {
        $option = ProductOption::firstOrCreate(
            ['handle' => 'size'],
            ['name' => ['en' => 'Size'], 'label' => ['en' => 'Size'], 'shared' => true],
        );

        foreach (self::SIZES as $position => $size) {
            self::sizeValue($option, $size, $position);
        }
    }

    public static function sizeValue(ProductOption $option, string $size, ?int $position = null)
    {
        $value = $option->values->first(fn ($value) => $value->translate('name') === $size);

        return $value ?? $option->values()->create([
            'name' => ['en' => $size],
            'position' => $position ?? $option->values()->count(),
        ]);
    }
}
