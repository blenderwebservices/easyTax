<?php

namespace App\Filament\Resources\Taxpayers\Pages;

use App\Filament\Resources\Taxpayers\TaxpayerResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListTaxpayers extends ListRecords
{
    protected static string $resource = TaxpayerResource::class;

    protected function getHeaderActions(): array
    {
        $user = Auth::user();
        $canAdd = $user?->canAddTaxpayer() ?? false;
        $used = $user ? $user->activeTaxpayers()->count() : 0;
        $max = $user ? $user->maxAllowedRfcs() : 1;

        return [
            CreateAction::make()
                ->label("Agregar RFC ({$used}/{$max})")
                ->visible($canAdd),

            Action::make('upgrade_plan')
                ->label("Límite alcanzado ({$used}/{$max}) — Mejorar Plan")
                ->icon('heroicon-o-arrow-up-circle')
                ->color('warning')
                ->modalHeading('Has alcanzado el límite de RFCs de tu plan')
                ->modalDescription("Tu plan actual permite hasta {$max} RFC(s) activos. Actualiza al siguiente plan para administrar más contribuyentes.")
                ->modalSubmitActionLabel('Ver Planes y Hacer Upgrade')
                ->action(fn () => redirect()->route('checkout.index'))
                ->visible(! $canAdd),
        ];
    }
}
