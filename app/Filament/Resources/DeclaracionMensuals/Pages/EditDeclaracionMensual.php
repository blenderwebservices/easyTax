<?php

namespace App\Filament\Resources\DeclaracionMensuals\Pages;

use App\Filament\Resources\DeclaracionMensuals\DeclaracionMensualResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditDeclaracionMensual extends EditRecord
{
    protected static string $resource = DeclaracionMensualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
