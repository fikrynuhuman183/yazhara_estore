<?php

namespace App\Filament\Pages\Product;

use App\Support\Availability;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Admin\Support\Pages\BaseEditRecord;
use Lunar\Models\ProductVariant;

/**
 * Whether the storefront sells a product, and each size's stock and purchase
 * price. Stock itself changes through purchases and orders, not here.
 */
class ManageProductStock extends BaseEditRecord
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Stock';
    }

    public static function getNavigationLabel(): string
    {
        return 'Stock';
    }

    public function getBreadcrumb(): string
    {
        return 'Stock';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'lucide-boxes';
    }

    protected function getDefaultHeaderActions(): array
    {
        return [];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction(),
        ];
    }

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        return [
            'availability' => $record->availability ?? Availability::AVAILABLE,
            'sizes' => $record->variants()->with('values')->get()
                ->map(fn (ProductVariant $variant) => [
                    'id' => $variant->id,
                    'size' => $variant->getOption() ?: $variant->sku,
                    'stock' => $variant->stock,
                    'purchase_price' => $variant->purchase_price,
                ])
                ->all(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        DB::transaction(function () use ($record, $data) {
            $record->forceFill(['availability' => $data['availability']])->save();

            foreach ($data['sizes'] ?? [] as $size) {
                $record->variants()->whereKey($size['id'])->update([
                    'purchase_price' => filled($size['purchase_price']) ? $size['purchase_price'] : null,
                ]);
            }
        });

        return $record;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Shown on the website')->schema([
                // Radio rather than toggle buttons: Lunar's admin theme doesn't style the selected toggle button.
                Radio::make('availability')
                    ->hiddenLabel()
                    ->options(Availability::OPTIONS)
                    ->descriptions([
                        Availability::AVAILABLE => 'Shows "In stock", or "Pre-order" when stock is zero.',
                        Availability::PRE_ORDER => 'Always shows "Pre-order", even with stock.',
                        Availability::OUT_OF_STOCK => 'Shows "Out of stock" and can\'t be ordered.',
                    ])
                    ->required(),
            ]),

            Section::make('Sizes')
                ->description('Add bottles under Catalog > Purchases. Stock below zero is bottles owed to pre-orders.')
                ->schema([
                    Repeater::make('sizes')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('size')->disabled()->dehydrated(),
                            TextInput::make('stock')->disabled()->dehydrated(false),
                            TextInput::make('purchase_price')
                                ->label('Purchase price')
                                ->prefix('LKR')
                                ->numeric()
                                ->minValue(0)
                                ->helperText('Set from the latest purchase.'),
                        ])
                        ->columns(3)
                        ->addable(false)
                        ->deletable(false)
                        ->reorderable(false),
                ]),
        ]);
    }
}
