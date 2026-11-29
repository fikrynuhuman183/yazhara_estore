<?php

namespace Database\Seeders;

use App\Models\FragranceProfile;
use App\Support\ProductTypes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lunar\FieldTypes\Text;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Channel;
use Lunar\Models\Collection;
use Lunar\Models\CollectionGroup;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductType;
use Lunar\Models\TaxClass;
use Lunar\Models\Url;

/**
 * Yazhara's perfume catalogue, from database/data/perfumes.json,
 * with product photos from database/data/images/<id>.<ext>. Run after
 * StoreSetupSeeder. Products that already exist (same URL slug) are skipped,
 * so it is safe to run again.
 */
class CatalogSeeder extends Seeder
{
    // Used when the catalogue data has no stock count for a size; stock is added through purchases.
    private const DEFAULT_STOCK = 0;

    public function run(): void
    {
        $oils = json_decode(file_get_contents(database_path('data/perfumes.json')), true);

        $type = ProductType::where('name', ProductTypes::PERFUME)->firstOrFail();
        $sizeOption = ProductOption::where('handle', 'size')->firstOrFail();
        $currency = Currency::getDefault();
        $taxClass = TaxClass::getDefault();
        $channel = Channel::getDefault();
        $customerGroup = CustomerGroup::getDefault();
        $collectionGroup = CollectionGroup::firstOrFail();

        foreach ($oils as $oil) {
            if (Url::where('slug', $oil['id'])->where('element_type', Product::morphName())->exists()) {
                $this->command?->info("Skipping {$oil['id']}: already exists.");

                continue;
            }

            DB::transaction(function () use ($oil, $type, $sizeOption, $currency, $taxClass, $channel, $customerGroup, $collectionGroup) {
                $product = Product::create([
                    'product_type_id' => $type->id,
                    'status' => 'published',
                    'attribute_data' => [
                        'name' => new TranslatedText(collect(['en' => new Text($oil['name'])])),
                        'description' => new TranslatedText(collect(['en' => new Text($oil['description'] ?? '')])),
                    ],
                ]);

                // The generated slug is replaced with the catalogue id.
                $product->urls()->update(['slug' => $oil['id']]);

                $product->scheduleChannel($channel);
                $product->scheduleCustomerGroup($customerGroup, pivotData: [
                    'visible' => true,
                    'purchasable' => true,
                ]);
                $product->collections()->attach($this->collection($collectionGroup, $oil['collection'])->id);
                $product->productOptions()->attach($sizeOption->id, ['position' => 1]);

                foreach ($oil['sizes'] as $size) {
                    $variant = $product->variants()->create([
                        'tax_class_id' => $taxClass->id,
                        'sku' => Str::upper("{$oil['id']}-{$size['label']}"),
                        'gtin' => $oil['barcode'] ?? null,
                        'stock' => $size['stock'] ?? self::DEFAULT_STOCK,
                        'purchasable' => 'always',
                        'shippable' => true,
                        'unit_quantity' => 1,
                    ]);

                    $variant->values()->attach(StoreSetupSeeder::sizeValue($sizeOption, $size['label'])->id);

                    $variant->prices()->create([
                        'currency_id' => $currency->id,
                        'price' => (int) round($size['price'] * $currency->factor),
                        'min_quantity' => 1,
                    ]);
                }

                FragranceProfile::create([
                    'product_id' => $product->id,
                    'brand' => $oil['brand'],
                    'concentration' => $oil['concentration'] ?? null,
                    'gender' => array_search($oil['gender'] ?? 'Unisex', FragranceProfile::GENDERS) ?: null,
                    'accords' => array_map(fn (string $name) => ['name' => $name], $oil['accords'] ?? []),
                    'top_notes' => $oil['topNotes'] ?? [],
                    'heart_notes' => $oil['heartNotes'] ?? [],
                    'base_notes' => $oil['baseNotes'] ?? [],
                    'caution' => $oil['caution'] ?? [],
                    'batch_number' => $oil['batchNumber'] ?? null,
                    'period_after_opening_months' => $oil['periodAfterOpeningMonths'] ?? null,
                ]);

                foreach (glob(database_path("data/images/{$oil['id']}.*")) as $index => $image) {
                    $product->addMedia($image)
                        ->preservingOriginal()
                        ->withCustomProperties(['primary' => $index === 0])
                        ->toMediaCollection(config('lunar.media.collection'));
                }
            });

            $this->command?->info("Added {$oil['id']}.");
        }
    }

    private function collection(CollectionGroup $group, string $name): Collection
    {
        $existing = Collection::where('collection_group_id', $group->id)
            ->get()
            ->first(fn (Collection $collection) => $collection->translateAttribute('name') === $name);

        return $existing ?? Collection::create([
            'collection_group_id' => $group->id,
            'type' => 'static',
            'attribute_data' => [
                'name' => new TranslatedText(collect(['en' => new Text($name)])),
            ],
        ]);
    }
}
