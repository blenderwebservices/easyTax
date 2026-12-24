<?php

namespace App\Filament\Resources\Taxpayers\Pages;

use App\Filament\Resources\Taxpayers\TaxpayerResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateTaxpayer extends CreateRecord
{
    protected static string $resource = TaxpayerResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        if (! $user || ! $user->canAddTaxpayer()) {
            Notification::make()
                ->title('Límite de RFCs alcanzado')
                ->body('Actualiza tu plan de suscripción para dar de alta más RFCs.')
                ->danger()
                ->send();

            $this->halt();
        }

        $data['owner_user_id'] = $user->id;

        return $data;
    }
}
