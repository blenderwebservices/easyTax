<?php

namespace App\Filament\Resources\DeclaracionMensuals\Pages;

use App\Filament\Resources\DeclaracionMensuals\DeclaracionMensualResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDeclaracionMensuals extends ListRecords
{
    protected static string $resource = DeclaracionMensualResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
