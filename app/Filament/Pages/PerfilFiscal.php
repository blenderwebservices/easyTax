<?php

namespace App\Filament\Pages;

use App\Exceptions\SatCertificateException;
use App\Models\User;
use App\Services\SatCertificateService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

class PerfilFiscal extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Perfil y Régimen Fiscal';

    protected static ?string $title = 'Perfil y Configuración SAT';

    protected static string|UnitEnum|null $navigationGroup = 'Configuración SAT';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.perfil-fiscal';

    public string $name = '';

    public string $email = '';

    public string $rfc = '';

    public string $razon_social = '';

    public string $regimen_fiscal = 'actividad_empresarial';

    public string $curp = '';

    public string $codigo_postal = '';

    public bool $sat_sync_connected = true;

    // FIEL / e.Firma
    public bool $fiel_configurada = false;

    public bool $fiel_has_files = false;

    public bool $fiel_vigente = false;

    public ?string $fiel_vigencia = null;

    public string $fiel_password = '';

    /** @var TemporaryUploadedFile|null */
    public $fiel_cer = null;

    /** @var TemporaryUploadedFile|null */
    public $fiel_key = null;

    // CSD (Certificado de Sello Digital)
    public bool $csd_configurado = false;

    public bool $csd_has_files = false;

    public bool $csd_vigente = false;

    public ?string $csd_numero_serie = null;

    public ?string $csd_vigencia = null;

    public string $csd_password = '';

    /** @var TemporaryUploadedFile|null */
    public $csd_cer = null;

    /** @var TemporaryUploadedFile|null */
    public $csd_key = null;

    public function mount(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->rfc = $user->rfc ?? '';
        $this->razon_social = $user->razon_social ?? '';
        $this->regimen_fiscal = $user->regimen_fiscal ?? 'actividad_empresarial';
        $this->curp = $user->curp ?? '';
        $this->codigo_postal = $user->codigo_postal ?? '';
        $this->sat_sync_connected = (bool) ($user->sat_sync_connected ?? true);

        $this->syncCertificateState($user, $certificateService);
    }

    public function cargarFiel(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $this->resetErrorBag(['fiel_cer', 'fiel_key', 'fiel_password', 'fiel_upload']);

        $this->validate([
            'fiel_cer' => ['required', 'file', 'max:2048'],
            'fiel_key' => ['required', 'file', 'max:2048'],
            'fiel_password' => ['required', 'string', 'min:1'],
        ], [
            'fiel_cer.required' => 'Selecciona el archivo .cer de tu e.Firma (FIEL).',
            'fiel_key.required' => 'Selecciona el archivo .key de tu e.Firma (FIEL).',
            'fiel_password.required' => 'Ingresa la contraseña de la llave privada FIEL.',
        ]);

        if (! $this->processCertificateUpload($user, SatCertificateService::TYPE_FIEL, $certificateService)) {
            return;
        }

        Notification::make()
            ->title('e.Firma (FIEL) Validada y Almacenada')
            ->body("Certificado verificado para el RFC {$this->rfc}. Vigente hasta {$this->fiel_vigencia}.")
            ->success()
            ->send();
    }

    public function cargarCsd(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $this->resetErrorBag(['csd_cer', 'csd_key', 'csd_password', 'csd_upload']);

        $this->validate([
            'csd_cer' => ['required', 'file', 'max:2048'],
            'csd_key' => ['required', 'file', 'max:2048'],
            'csd_password' => ['required', 'string', 'min:1'],
        ], [
            'csd_cer.required' => 'Selecciona el archivo .cer de tu CSD.',
            'csd_key.required' => 'Selecciona el archivo .key de tu CSD.',
            'csd_password.required' => 'Ingresa la contraseña de la llave privada CSD.',
        ]);

        if (! $this->processCertificateUpload($user, SatCertificateService::TYPE_CSD, $certificateService)) {
            return;
        }

        Notification::make()
            ->title('CSD Validado y Almacenado')
            ->body("Certificado No. Serie {$this->csd_numero_serie} verificado para el RFC {$this->rfc}. Vigente hasta {$this->csd_vigencia}.")
            ->success()
            ->send();
    }

    public function eliminarFiel(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $certificateService->deleteForUser($user, SatCertificateService::TYPE_FIEL);
        $this->fiel_cer = null;
        $this->fiel_key = null;
        $this->fiel_password = '';
        $this->syncCertificateState($user->fresh(), $certificateService);

        Notification::make()
            ->title('e.Firma (FIEL) Eliminada')
            ->body('Los archivos de tu e.Firma fueron eliminados de tu cuenta.')
            ->warning()
            ->send();
    }

    public function eliminarCsd(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $certificateService->deleteForUser($user, SatCertificateService::TYPE_CSD);
        $this->csd_cer = null;
        $this->csd_key = null;
        $this->csd_password = '';
        $this->syncCertificateState($user->fresh(), $certificateService);

        Notification::make()
            ->title('CSD Eliminado')
            ->body('Los archivos de tu Certificado de Sello Digital fueron eliminados de tu cuenta.')
            ->warning()
            ->send();
    }

    public function probarConexionFiel(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        try {
            $metadata = $certificateService->verifyStoredForUser($user, SatCertificateService::TYPE_FIEL);

            Notification::make()
                ->title('Verificación de e.Firma (FIEL) Exitosa')
                ->body("Certificado válido y vigente hasta {$metadata['valid_to']->format('d/m/Y')}. No. Serie: {$metadata['serial_number']} (RFC {$metadata['rfc']}).")
                ->success()
                ->send();
        } catch (SatCertificateException $e) {
            Notification::make()
                ->title('No se pudo verificar la e.Firma (FIEL)')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function probarSelladoCsd(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        try {
            $metadata = $certificateService->verifyStoredForUser($user, SatCertificateService::TYPE_CSD);

            Notification::make()
                ->title('Verificación de Sello CSD Exitosa')
                ->body("Par de llaves .cer/.key válido para el RFC {$metadata['rfc']}. No. Serie: {$metadata['serial_number']}. Vigente hasta {$metadata['valid_to']->format('d/m/Y')}.")
                ->success()
                ->send();
        } catch (SatCertificateException $e) {
            Notification::make()
                ->title('No se pudo verificar el CSD')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function guardar(SatCertificateService $certificateService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $this->resetErrorBag(['fiel_upload', 'csd_upload']);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'rfc' => ['required', 'string', 'min:12', 'max:13'],
            'regimen_fiscal' => ['required', 'string', 'in:actividad_empresarial,resico,arrendamiento,sueldos'],
        ]);

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
            'rfc' => strtoupper(trim($this->rfc)),
            'razon_social' => strtoupper(trim($this->razon_social)),
            'regimen_fiscal' => $this->regimen_fiscal,
            'curp' => strtoupper(trim($this->curp)),
            'codigo_postal' => trim($this->codigo_postal),
            'sat_sync_connected' => $this->sat_sync_connected,
        ]);

        if ($this->hasPendingUpload(SatCertificateService::TYPE_FIEL)) {
            if (! $this->processCertificateUpload($user, SatCertificateService::TYPE_FIEL, $certificateService)) {
                return;
            }
        }

        if ($this->hasPendingUpload(SatCertificateService::TYPE_CSD)) {
            if (! $this->processCertificateUpload($user, SatCertificateService::TYPE_CSD, $certificateService)) {
                return;
            }
        }

        Notification::make()
            ->title('Perfil Fiscal Actualizado')
            ->body('Tus datos y credenciales ante el SAT fueron guardados con cifrado seguro.')
            ->success()
            ->send();
    }

    private function processCertificateUpload(
        User $user,
        string $type,
        SatCertificateService $certificateService
    ): bool {
        $isFiel = $type === SatCertificateService::TYPE_FIEL;
        $cerFile = $isFiel ? $this->fiel_cer : $this->csd_cer;
        $keyFile = $isFiel ? $this->fiel_key : $this->csd_key;
        $password = $isFiel ? $this->fiel_password : $this->csd_password;
        $errorKey = $isFiel ? 'fiel_upload' : 'csd_upload';

        if (! $cerFile || ! $keyFile) {
            $message = 'Debes seleccionar tanto el archivo .cer como el archivo .key.';
            $this->addError($errorKey, $message);
            Notification::make()->title('Archivos incompletos')->body($message)->danger()->send();

            return false;
        }

        if (strtolower((string) $cerFile->getClientOriginalExtension()) !== 'cer') {
            $message = 'El archivo de certificado debe tener extensión .cer.';
            $this->addError($errorKey, $message);
            Notification::make()->title('Extensión inválida')->body($message)->danger()->send();

            return false;
        }

        if (strtolower((string) $keyFile->getClientOriginalExtension()) !== 'key') {
            $message = 'El archivo de llave privada debe tener extensión .key.';
            $this->addError($errorKey, $message);
            Notification::make()->title('Extensión inválida')->body($message)->danger()->send();

            return false;
        }

        if ($password === '') {
            $message = 'Ingresa la contraseña de la llave privada.';
            $this->addError($errorKey, $message);
            Notification::make()->title('Contraseña requerida')->body($message)->danger()->send();

            return false;
        }

        try {
            $cerContents = (string) ($cerFile->get() ?? @file_get_contents($cerFile->getRealPath()));
            $keyContents = (string) ($keyFile->get() ?? @file_get_contents($keyFile->getRealPath()));

            $certificateService->storeForUser(
                $user,
                $type,
                $cerContents,
                $keyContents,
                $password,
                $this->rfc
            );

            if ($isFiel) {
                $this->fiel_cer = null;
                $this->fiel_key = null;
                $this->fiel_password = '';
            } else {
                $this->csd_cer = null;
                $this->csd_key = null;
                $this->csd_password = '';
            }

            $this->syncCertificateState($user->fresh(), $certificateService);

            return true;
        } catch (SatCertificateException $e) {
            $this->addError($errorKey, $e->getMessage());
            Notification::make()
                ->title($isFiel ? 'Error al validar e.Firma (FIEL)' : 'Error al validar CSD')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return false;
        }
    }

    private function hasPendingUpload(string $type): bool
    {
        return $type === SatCertificateService::TYPE_FIEL
            ? ($this->fiel_cer !== null || $this->fiel_key !== null)
            : ($this->csd_cer !== null || $this->csd_key !== null);
    }

    private function syncCertificateState(User $user, SatCertificateService $certificateService): void
    {
        $this->fiel_configurada = (bool) $user->fiel_configurada;
        $this->fiel_has_files = $certificateService->hasStoredFiles($user, SatCertificateService::TYPE_FIEL);
        $this->fiel_vigencia = $user->fiel_vigencia?->format('d/m/Y');
        $this->fiel_vigente = $user->fiel_vigencia !== null && $user->fiel_vigencia->isFuture();

        $this->csd_configurado = (bool) $user->csd_configurado;
        $this->csd_has_files = $certificateService->hasStoredFiles($user, SatCertificateService::TYPE_CSD);
        $this->csd_numero_serie = $user->csd_numero_serie;
        $this->csd_vigencia = $user->csd_vigencia?->format('d/m/Y');
        $this->csd_vigente = $user->csd_vigencia !== null && $user->csd_vigencia->isFuture();
    }

    private function resolveUser(): ?User
    {
        return Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
    }
}
