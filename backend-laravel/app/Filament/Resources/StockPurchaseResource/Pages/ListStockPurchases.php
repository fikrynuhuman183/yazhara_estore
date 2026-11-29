<?php

namespace App\Filament\Resources\StockPurchaseResource\Pages;

use App\Filament\Resources\StockPurchaseResource;
use Filament\Actions\CreateAction;
use Lunar\Admin\Support\Pages\BaseListRecords;

class ListStockPurchases extends BaseListRecords
{
    protected static string $resource = StockPurchaseResource::class;

    protected function getDefaultHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add purchase'),
        ];
    }
}
