<?php

namespace App\Filament\Pages\Product;

use App\Models\FragranceProfile;
use App\Support\ProductTypes;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Admin\Support\Pages\BaseEditRecord;

/**
 * Perfume details for a product: brand, notes, accords, performance and
 * the details printed on the bottle or box.
 */
class ManageProductFragrance extends BaseEditRecord
{
    protected static string $resource = ProductResource::class;

    public const DEFAULT_ACCORD_COLOR = '#c9b79c';

    public function getTitle(): string|Htmlable
    {
        return 'Fragrance';
    }

    public static function getNavigationLabel(): string
    {
        return 'Fragrance';
    }

    public function getBreadcrumb(): string
    {
        return 'Fragrance';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'lucide-flask-conical';
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return ! ProductTypes::isCombo($parameters['record']);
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
        $profile = $this->getRecord()->fragranceProfile;

        return [
            ...($profile?->only([
                'brand', 'concentration', 'gender', 'edition', 'longevity', 'projection',
                'batch_number', 'period_after_opening_months',
            ]) ?? []),
            'accords' => $profile?->accords ?? [],
            'top_notes' => $profile?->top_notes ?? [],
            'heart_notes' => $profile?->heart_notes ?? [],
            'base_notes' => $profile?->base_notes ?? [],
            'seasons' => $profile?->seasons ?? [],
            'occasions' => $profile?->occasions ?? [],
            'caution' => $profile?->caution ?? [],
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $data['accords'] = collect($data['accords'] ?? [])
            ->map(fn (array $accord) => [
                'name' => $accord['name'],
                'color' => ($accord['color'] ?? null) ?: null,
            ])
            ->values()
            ->all();

        FragranceProfile::updateOrCreate(['product_id' => $record->getKey()], $data);

        return $record;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')->schema([
                TextInput::make('brand')->required()->maxLength(255),
                TextInput::make('concentration')
                    ->placeholder('Eau de Parfum, Extrait de Parfum…')
                    ->maxLength(255),
                Select::make('gender')->options(FragranceProfile::GENDERS),
                TextInput::make('edition')
                    ->placeholder('Standard')
                    ->maxLength(255),
                TextInput::make('longevity')
                    ->placeholder('8-10 hours')
                    ->maxLength(255),
                TextInput::make('projection')
                    ->placeholder('Moderate')
                    ->maxLength(255),
            ])->columns(2),

            Section::make('Accords')
                ->description('Shown as coloured bars on the product page, strongest first.')
                ->schema([
                    Repeater::make('accords')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('name')->required(),
                            ColorPicker::make('color')->default(self::DEFAULT_ACCORD_COLOR),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('Add accord'),
                ]),

            Section::make('Notes')->schema([
                TagsInput::make('top_notes')->label('Top notes'),
                TagsInput::make('heart_notes')->label('Heart notes'),
                TagsInput::make('base_notes')->label('Base notes'),
            ]),

            Section::make('When to wear')->schema([
                TagsInput::make('seasons'),
                TagsInput::make('occasions'),
            ])->columns(2),

            Section::make('Label')
                ->description('Printed on the bottle or box.')
                ->schema([
                    TagsInput::make('caution')->columnSpanFull(),
                    TextInput::make('batch_number')->maxLength(255),
                    TextInput::make('period_after_opening_months')
                        ->label('Period after opening (months)')
                        ->integer()
                        ->minValue(1),
                ])->columns(2),
        ]);
    }
}
