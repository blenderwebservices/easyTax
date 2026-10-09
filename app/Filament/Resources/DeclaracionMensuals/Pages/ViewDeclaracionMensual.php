<?php

namespace App\Filament\Resources\DeclaracionMensuals\Pages;

use App\Filament\Resources\DeclaracionMensuals\DeclaracionMensualResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewDeclaracionMensual extends ViewRecord
{
    protected static string $resource = DeclaracionMensualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
