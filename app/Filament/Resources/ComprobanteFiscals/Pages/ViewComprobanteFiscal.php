<?php

namespace App\Filament\Resources\ComprobanteFiscals\Pages;

use App\Filament\Resources\ComprobanteFiscals\ComprobanteFiscalResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewComprobanteFiscal extends ViewRecord
{
    protected static string $resource = ComprobanteFiscalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ver_pdf')
                ->label('Ver PDF (CFDI 4.0)')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->url(fn ($record) => route('cfdi.pdf', ['id' => $record->id]))
                ->openUrlInNewTab(),
            Action::make('descargar_xml')
                ->label('Descargar XML')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(fn ($record) => route('cfdi.xml', ['id' => $record->id]))
                ->openUrlInNewTab(),
            EditAction::make(),
        ];
    }
}
