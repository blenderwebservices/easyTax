<?php

namespace App\Filament\Resources\ComprobanteFiscals\Pages;

use App\Filament\Resources\ComprobanteFiscals\ComprobanteFiscalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComprobanteFiscals extends ListRecords
{
    protected static string $resource = ComprobanteFiscalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
