<?php

namespace App\Filament\Resources\ComprobanteFiscals\Pages;

use App\Filament\Resources\ComprobanteFiscals\ComprobanteFiscalResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewComprobanteFiscal extends ViewRecord
{
    protected static string $resource = ComprobanteFiscalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
