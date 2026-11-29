<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthenticityCodeResource\Pages\ListAuthenticityCodes;
use App\Models\AuthenticityCode;
use App\Support\AuthenticityCodes;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Lunar\Admin\Support\Resources\BaseResource;

/**
 * Product serial numbers and how often customers have checked each one.
 * Codes are added with "Import CSV" on the list page.
 */
class AuthenticityCodeResource extends BaseResource
{
    protected static ?string $permission = 'catalog:manage-products';

    protected static ?string $model = AuthenticityCode::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 5;

    public static function getNavigationIcon(): ?string
    {
        return 'lucide-shield-check';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.catalog');
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->defaultSort('last_scanned_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),
                TextColumn::make('batch')
                    ->color('gray'),
                TextColumn::make('scans')
                    ->label('Checks')
                    ->badge()
                    ->color(fn (int $state) => match (true) {
                        $state > AuthenticityCodes::SAFE_SCANS => 'danger',
                        $state > 0 => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('first_scanned_at')
                    ->label('First checked')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('last_scanned_at')
                    ->label('Last checked')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('suspicious')
                    ->label('Checked more than '.AuthenticityCodes::SAFE_SCANS.' times')
                    ->query(fn (Builder $query) => $query->where('scans', '>', AuthenticityCodes::SAFE_SCANS)),
                Filter::make('checked')
                    ->label('Checked at least once')
                    ->query(fn (Builder $query) => $query->where('scans', '>', 0)),
                SelectFilter::make('batch')
                    ->options(fn () => AuthenticityCode::query()->distinct()->orderBy('batch')->pluck('batch', 'batch')->filter()->all()),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListAuthenticityCodes::route('/'),
        ];
    }
}
