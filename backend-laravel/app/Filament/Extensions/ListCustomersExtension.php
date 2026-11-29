<?php

namespace App\Filament\Extensions;

use App\Support\CustomerExport;
use Filament\Actions\Action;
use Lunar\Admin\Support\Extending\ListPageExtension;

/**
 * Adds "Download CSV" to the admin's Customers page: every customer's name,
 * mobile number, email and address, ready to open in Excel.
 */
class ListCustomersExtension extends ListPageExtension
{
    public function headerActions(array $actions): array
    {
        return [
            ...$actions,
            Action::make('download_customers')
                ->label('Download CSV')
                ->icon('lucide-download')
                ->color('gray')
                ->action(fn (CustomerExport $export) => $export->download()),
        ];
    }
}
