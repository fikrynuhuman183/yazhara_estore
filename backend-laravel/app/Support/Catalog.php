<?php

namespace App\Support;

use App\Models\FragranceProfile;
use Illuminate\Database\Eloquent\Builder;
use Lunar\Models\Currency;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;

/**
 * Builds the catalogue in the shapes the storefront components use. Product
 * and combo ids are URL slugs, so routes such as #/products/<slug> stay
 * readable.
 */
class Catalog
{
    private const DEFAULT_ACCORD_COLOR = '#c9b79c';

    private ?Currency $currency = null;

    /** Published products with everything the storefront shows. */
    public function products(): Builder
    {
        return Product::query()
            ->where('status', 'published')
            ->with([
                'productType',
                'defaultUrl',
                'collections.defaultUrl',
                'tags',
                'media',
                'variants.values',
                'variants.product',
                'variants.basePrices',
                'fragranceProfile',
                'comboItems',
            ]);
    }

    /** @return array{products: array, combos: array} */
    public function all(): array
    {
        [$combos, $perfumes] = $this->products()->get()->partition(
            fn (Product $product) => ProductTypes::isCombo($product),
        );

        return [
            'products' => $perfumes->map(fn ($product) => $this->perfume($product))->values()->all(),
            'combos' => $combos->map(fn ($product) => $this->combo($product))->values()->all(),
        ];
    }

    public function present(Product $product): array
    {
        return ProductTypes::isCombo($product) ? $this->combo($product) : $this->perfume($product);
    }

    public function perfume(Product $product): array
    {
        $profile = $product->fragranceProfile;
        $collection = $product->collections->first();

        return [
            'id' => $product->defaultUrl?->slug,
            'name' => $product->translateAttribute('name'),
            'brand' => $profile?->brand ?? '',
            'productType' => ProductTypes::PERFUME,
            'collection' => $collection?->translateAttribute('name'),
            'collectionHandle' => $collection?->defaultUrl?->slug,
            'concentration' => $profile?->concentration ?? 'Not specified',
            'gender' => FragranceProfile::GENDERS[$profile?->gender] ?? 'Not specified',
            'edition' => $profile?->edition ?? 'Standard',
            'images' => $this->images($product),
            'sizes' => $this->sizes($product),
            'description' => $this->description($product),
            'accords' => collect($profile?->accords ?? [])
                ->map(fn (array $accord) => [
                    'name' => $accord['name'],
                    'color' => $accord['color'] ?? self::DEFAULT_ACCORD_COLOR,
                ])
                ->all(),
            'notes' => [
                'opening' => $profile?->top_notes ?? [],
                'heart' => $profile?->heart_notes ?? [],
                'base' => $profile?->base_notes ?? [],
            ],
            'longevity' => $profile?->longevity,
            'projection' => $profile?->projection,
            'seasons' => $profile?->seasons ?? [],
            'occasions' => $profile?->occasions ?? [],
            'caution' => $profile?->caution ?? [],
            'batchNumber' => $profile?->batch_number,
            'periodAfterOpeningMonths' => $profile?->period_after_opening_months,
            'bestSeller' => $this->hasTag($product, 'best-seller'),
        ];
    }

    public function combo(Product $product): array
    {
        return [
            'id' => $product->defaultUrl?->slug,
            'name' => $product->translateAttribute('name'),
            'gender' => FragranceProfile::GENDERS[$product->fragranceProfile?->gender] ?? 'Unisex',
            'image' => $this->images($product)[0] ?? null,
            'featured' => $this->hasTag($product, 'featured'),
            'bestSeller' => $this->hasTag($product, 'best-seller'),
            'description' => $this->description($product),
            'sizes' => $this->sizes($product),
            'included' => $product->comboItems
                ->map(fn ($item) => [
                    'name' => $item->name,
                    'brand' => $item->brand,
                    'description' => $item->description ?? '',
                    'accords' => collect($item->accords ?? [])->pluck('name')->all(),
                ])
                ->all(),
        ];
    }

    /** Sizes from smallest to largest, priced in the default currency. */
    private function sizes(Product $product): array
    {
        return $product->variants
            ->map(function (ProductVariant $variant) {
                $label = $variant->values->first()?->translate('name') ?? $variant->sku;
                $price = $variant->basePrices->firstWhere('currency_id', $this->currency()->id);
                $amount = $price ? $price->price->decimal(rounding: false) : 0;
                $original = $price?->compare_price?->value ? $price->compare_price->decimal(rounding: false) : null;

                return [
                    'label' => $label,
                    'variantId' => $variant->id,
                    'price' => $amount,
                    'originalPrice' => $original > $amount ? $original : null,
                    'availability' => Availability::of($variant),
                ];
            })
            ->sortBy(fn (array $size) => (float) $size['label'])
            ->values()
            ->all();
    }

    /** Image URLs, the primary image first. */
    private function images(Product $product): array
    {
        return $product->media
            ->where('collection_name', config('lunar.media.collection'))
            ->sortBy([
                fn ($a, $b) => (int) $b->getCustomProperty('primary') <=> (int) $a->getCustomProperty('primary'),
                fn ($a, $b) => $a->order_column <=> $b->order_column,
            ])
            ->map(fn ($media) => $media->getUrl())
            ->values()
            ->all();
    }

    // The admin edits descriptions as rich text; the storefront shows text.
    private function description(Product $product): string
    {
        $html = (string) $product->translateAttribute('description');
        $text = strip_tags(preg_replace('/<\/(p|div|li|h\d)>|<br\s*\/?>/i', "\n", $html));

        return trim(preg_replace("/\n{2,}/", "\n\n", html_entity_decode($text, ENT_QUOTES | ENT_HTML5)));
    }

    private function hasTag(Product $product, string $value): bool
    {
        return $product->tags->contains(fn ($tag) => strcasecmp($tag->value, $value) === 0);
    }

    private function currency(): Currency
    {
        return $this->currency ??= Currency::getDefault();
    }

    public function find(string $slug): ?Product
    {
        return $this->products()
            ->whereHas('defaultUrl', fn (Builder $query) => $query->where('slug', $slug))
            ->first();
    }
}
