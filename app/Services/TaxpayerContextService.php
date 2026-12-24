<?php

namespace App\Services;

use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\SincronizacionSat;
use App\Models\Taxpayer;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;

class TaxpayerContextService
{
    public const SESSION_KEY = 'active_taxpayer_id';

    public function ensurePrimaryTaxpayer(User $user): ?Taxpayer
    {
        $existing = $user->activeTaxpayers()->orderBy('id')->first();
        if ($existing) {
            return $existing;
        }

        if (empty($user->rfc)) {
            return null;
        }

        $fielPassword = null;
        $fielConfigurada = (bool) $user->fiel_configurada;
        try {
            $fielPassword = $user->fiel_password;
        } catch (DecryptException) {
            $fielPassword = null;
            $fielConfigurada = false;
        }

        $csdPassword = null;
        $csdConfigurado = (bool) $user->csd_configurado;
        try {
            $csdPassword = $user->csd_password;
        } catch (DecryptException) {
            $csdPassword = null;
            $csdConfigurado = false;
        }

        $taxpayer = Taxpayer::firstOrCreate(
            [
                'owner_user_id' => $user->id,
                'rfc' => strtoupper(trim($user->rfc)),
            ],
            [
                'razon_social' => $user->razon_social ? strtoupper($user->razon_social) : strtoupper($user->name),
                'regimen_fiscal' => $user->regimen_fiscal ?? 'actividad_empresarial',
                'curp' => $user->curp,
                'codigo_postal' => $user->codigo_postal,
                'sat_sync_connected' => (bool) $user->sat_sync_connected,
                'sat_last_synced_at' => $user->sat_last_synced_at,
                'fiel_cer_path' => $user->fiel_cer_path,
                'fiel_key_path' => $user->fiel_key_path,
                'fiel_password' => $fielPassword,
                'fiel_configurada' => $fielConfigurada,
                'fiel_vigencia' => $user->fiel_vigencia,
                'csd_cer_path' => $user->csd_cer_path,
                'csd_key_path' => $user->csd_key_path,
                'csd_password' => $csdPassword,
                'csd_numero_serie' => $user->csd_numero_serie,
                'csd_configurado' => $csdConfigurado,
                'csd_vigencia' => $user->csd_vigencia,
                'is_active' => true,
            ]
        );

        ComprobanteFiscal::where('user_id', $user->id)->whereNull('taxpayer_id')->update(['taxpayer_id' => $taxpayer->id]);
        DeclaracionMensual::where('user_id', $user->id)->whereNull('taxpayer_id')->update(['taxpayer_id' => $taxpayer->id]);
        SincronizacionSat::where('user_id', $user->id)->whereNull('taxpayer_id')->update(['taxpayer_id' => $taxpayer->id]);

        return $taxpayer;
    }

    public function getActiveTaxpayer(?User $user): ?Taxpayer
    {
        if (! $user) {
            return null;
        }

        $activeId = session(self::SESSION_KEY);
        if ($activeId) {
            $taxpayer = $user->activeTaxpayers()->whereKey($activeId)->first();
            if ($taxpayer) {
                return $taxpayer;
            }
        }

        $primary = $this->ensurePrimaryTaxpayer($user);
        if ($primary) {
            session([self::SESSION_KEY => $primary->id]);
        }

        return $primary;
    }

    public function setActiveTaxpayer(User $user, int $taxpayerId): bool
    {
        $taxpayer = $user->activeTaxpayers()->whereKey($taxpayerId)->first();
        if (! $taxpayer) {
            return false;
        }

        session([self::SESSION_KEY => $taxpayer->id]);

        return true;
    }
}
