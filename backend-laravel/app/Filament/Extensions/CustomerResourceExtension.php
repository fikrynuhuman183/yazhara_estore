<?php

namespace App\Filament\Extensions;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Lunar\Admin\Support\Extending\ResourceExtension;

/**
 * Shows each customer's mobile number in the admin's customer list, so staff
 * can search customers by phone.
 */
class CustomerResourceExtension extends ResourceExtension
{
    public function extendTable(Table $table): Table
    {
        return $table->pushColumns([
            TextColumn::make('users.phone')
                ->label('Mobile')
                ->searchable(),
        ]);
    }
}
