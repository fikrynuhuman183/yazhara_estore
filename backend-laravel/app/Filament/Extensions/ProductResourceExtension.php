<?php

namespace App\Filament\Extensions;

use App\Filament\Pages\Product\ManageProductCombo;
use App\Filament\Pages\Product\ManageProductFragrance;
use App\Filament\Pages\Product\ManageProductStock;
use Lunar\Admin\Filament\Resources\ProductResource\Pages\EditProduct;
use Lunar\Admin\Support\Extending\ResourceExtension;

/**
 * Adds Yazhara's fragrance pages to Lunar's product editor, right after the
 * main "Basic information" page.
 */
class ProductResourceExtension extends ResourceExtension
{
    private const PAGES = [
        ManageProductFragrance::class,
        ManageProductStock::class,
        ManageProductCombo::class,
    ];

    public function extendPages(array $pages): array
    {
        return [
            ...$pages,
            'fragrance' => ManageProductFragrance::route('/{record}/fragrance'),
            'stock' => ManageProductStock::route('/{record}/stock'),
            'combo' => ManageProductCombo::route('/{record}/combo'),
        ];
    }

    public function extendSubNavigation(array $pages): array
    {
        $position = array_search(EditProduct::class, $pages, true);
        $position = $position === false ? 0 : $position + 1;

        array_splice($pages, $position, 0, self::PAGES);

        return $pages;
    }
}
