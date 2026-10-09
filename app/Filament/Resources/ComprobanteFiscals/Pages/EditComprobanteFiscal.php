<?php

namespace App\Filament\Resources\ComprobanteFiscals\Pages;

use App\Filament\Resources\ComprobanteFiscals\ComprobanteFiscalResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditComprobanteFiscal extends EditRecord
{
    protected static string $resource = ComprobanteFiscalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
