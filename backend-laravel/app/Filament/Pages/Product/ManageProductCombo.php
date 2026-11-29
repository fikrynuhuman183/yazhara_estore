<?php

namespace App\Filament\Pages\Product;

use App\Models\FragranceProfile;
use App\Support\ProductTypes;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Admin\Support\Pages\BaseEditRecord;

/**
 * The perfumes included in a combo package, and who the combo is for.
 */
class ManageProductCombo extends BaseEditRecord
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Combo contents';
    }

    public static function getNavigationLabel(): string
    {
        return 'Combo contents';
    }

    public function getBreadcrumb(): string
    {
        return 'Combo contents';
    }

    public static function getNavigationIcon(): ?string
    {
        return 'lucide-package';
    }

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return ProductTypes::isCombo($parameters['record']);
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
            'gender' => $record->fragranceProfile?->gender,
            'items' => $record->comboItems
                ->map(fn ($item) => [
                    'name' => $item->name,
                    'brand' => $item->brand,
                    'description' => $item->description,
                    'accords' => collect($item->accords ?? [])->pluck('name')->all(),
                ])
                ->all(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        DB::transaction(function () use ($record, $data) {
            FragranceProfile::updateOrCreate(
                ['product_id' => $record->getKey()],
                ['gender' => $data['gender'] ?? null],
            );

            // Saving replaces the whole list, in the order shown.
            $record->comboItems()->delete();

            collect($data['items'] ?? [])->values()->each(
                fn (array $item, int $rank) => $record->comboItems()->create([
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'description' => $item['description'] ?? null,
                    'accords' => collect($item['accords'] ?? [])
                        ->map(fn ($name) => ['name' => $name, 'color' => null])
                        ->all(),
                    'rank' => $rank,
                ]),
            );
        });

        return $record;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Select::make('gender')
                    ->options(FragranceProfile::GENDERS)
                    ->placeholder('Unisex'),
            ]),

            Section::make('Included perfumes')
                ->description('Drag to reorder.')
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('name')->required()->maxLength(255),
                            TextInput::make('brand')->required()->maxLength(255),
                            Textarea::make('description')->rows(2)->columnSpanFull(),
                            TagsInput::make('accords')->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->itemLabel(fn (array $state) => $state['name'] ?? null)
                        ->collapsible()
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('Add perfume'),
                ]),
        ]);
    }
}
