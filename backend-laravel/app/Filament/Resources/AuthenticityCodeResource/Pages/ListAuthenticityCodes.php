<?php

namespace App\Filament\Resources\AuthenticityCodeResource\Pages;

use App\Filament\Resources\AuthenticityCodeResource;
use App\Support\AuthenticityCodes;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Lunar\Admin\Support\Pages\BaseListRecords;

class ListAuthenticityCodes extends BaseListRecords
{
    protected static string $resource = AuthenticityCodeResource::class;

    protected function getDefaultHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import CSV')
                ->icon('lucide-upload')
                ->modalDescription('Upload a CSV of serial numbers: one per row, or many per row. Codes already in the list are skipped, keeping their check counts.')
                ->schema([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->storeFiles(false)
                        ->required(),
                    TextInput::make('batch')
                        ->helperText('Optional label for these codes, e.g. "5000 labels, Nov 2026". The file name is used if left empty.')
                        ->maxLength(255),
                ])
                ->action(function (array $data, AuthenticityCodes $codes): void {
                    /** @var TemporaryUploadedFile $file */
                    $file = $data['file'];
                    $result = $codes->import(
                        $file->getRealPath(),
                        filled($data['batch'] ?? null) ? $data['batch'] : $file->getClientOriginalName(),
                    );

                    Notification::make()
                        ->title(number_format($result['added']).' new codes imported')
                        ->body(number_format($result['existing']).' were already in the list. '
                            .number_format($result['skipped']).' cells were not codes and were skipped.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
