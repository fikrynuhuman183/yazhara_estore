<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockPurchaseResource\Pages\ListStockPurchases;
use App\Models\StockPurchase;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Lunar\Admin\Support\Resources\BaseResource;
use Lunar\Models\ProductVariant;

/**
 * Bottles bought for stock. Adding a purchase adds to the size's stock and
 * sets its purchase price; deleting one takes the stock back off.
 */
class StockPurchaseResource extends BaseResource
{
    protected static ?string $permission = 'catalog:manage-products';

    protected static ?string $model = StockPurchase::class;

    protected static ?string $modelLabel = 'purchase';

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): ?string
    {
        return 'lucide-package-plus';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.catalog');
    }

    public static function getNavigationLabel(): string
    {
        return 'Purchases';
    }

    /** "Khamrah (100ml)" for each size, A to Z. */
    public static function variantOptions(): array
    {
        return ProductVariant::with(['product', 'values'])
            ->get()
            ->mapWithKeys(fn (ProductVariant $variant) => [
                $variant->id => trim($variant->getDescription().' ('.$variant->getOption().')', ' ()'),
            ])
            ->sort()
            ->all();
    }

    public static function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_variant_id')
                ->label('Product')
                ->options(fn () => self::variantOptions())
                ->searchable()
                ->required(),
            TextInput::make('quantity')
                ->label('Bottles')
                ->integer()
                ->minValue(1)
                ->required(),
            TextInput::make('unit_cost')
                ->label('Cost per bottle')
                ->prefix('LKR')
                ->numeric()
                ->minValue(0)
                ->required(),
            DatePicker::make('purchased_on')
                ->label('Purchase date')
                ->default(now())
                ->maxDate(now())
                ->required(),
            TextInput::make('note')
                ->maxLength(255)
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->defaultSort('purchased_on', 'desc')
            ->columns([
                TextColumn::make('purchased_on')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('variant.product_variant_id')
                    ->label('Product')
                    ->state(fn (StockPurchase $record) => trim($record->variant?->getDescription().' ('.$record->variant?->getOption().')', ' ()')),
                TextColumn::make('quantity')
                    ->label('Bottles')
                    ->numeric(),
                TextColumn::make('unit_cost')
                    ->label('Cost per bottle')
                    ->money('LKR'),
                TextColumn::make('total')
                    ->label('Total')
                    ->state(fn (StockPurchase $record) => $record->quantity * $record->unit_cost)
                    ->money('LKR'),
                TextColumn::make('note')
                    ->color('gray')
                    ->limit(40),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->modalDescription('Its bottles are taken back off stock.'),
            ]);
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListStockPurchases::route('/'),
        ];
    }
}
