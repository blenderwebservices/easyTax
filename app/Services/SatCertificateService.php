<?php

namespace App\Services;

use App\Exceptions\SatCertificateException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PhpCfdi\Credentials\Certificate;
use PhpCfdi\Credentials\Credential;
use PhpCfdi\Credentials\PrivateKey;
use Throwable;

class SatCertificateService
{
    public const TYPE_FIEL = 'fiel';

    public const TYPE_CSD = 'csd';

    private const DISK = 'local';

    /**
     * Validate a SAT certificate (.cer), private key (.key), and password.
     *
     * @return array{
     *     rfc: string,
     *     legal_name: string,
     *     serial_number: string,
     *     valid_from: Carbon,
     *     valid_to: Carbon,
     *     type: string,
     *     credential: Credential
     * }
     *
     * @throws SatCertificateException
     */
    public function validateAndParse(
        string $cerContents,
        string $keyContents,
        string $password,
        string $expectedType,
        ?string $expectedRfc = null
    ): array {
        if ($cerContents === '') {
            throw new SatCertificateException('El archivo de certificado (.cer) está vacío.');
        }

        if ($keyContents === '') {
            throw new SatCertificateException('El archivo de llave privada (.key) está vacío.');
        }

        if ($password === '') {
            throw new SatCertificateException('Debes proporcionar la contraseña de la llave privada.');
        }

        try {
            $certificate = new Certificate($cerContents);
        } catch (Throwable $e) {
            Log::warning('Error al parsear certificado .cer SAT', [
                'exception' => $e->getMessage(),
                'openssl_error' => openssl_error_string() ?: null,
                'bytes' => strlen($cerContents),
            ]);

            throw new SatCertificateException(
                'El archivo .cer no es un certificado X.509 válido del SAT.',
                previous: $e
            );
        }

        try {
            $privateKey = new PrivateKey($keyContents, $password);
        } catch (Throwable $e) {
            Log::warning('Error al descifrar llave privada .key SAT', [
                'exception' => $e->getMessage(),
                'openssl_error' => openssl_error_string() ?: null,
                'bytes' => strlen($keyContents),
            ]);

            throw new SatCertificateException(
                'No se pudo descifrar la llave privada (.key). Verifica el archivo y la contraseña.',
                previous: $e
            );
        }

        try {
            $credential = new Credential($certificate, $privateKey);
        } catch (Throwable $e) {
            throw new SatCertificateException(
                'La llave privada (.key) no corresponde al certificado (.cer) proporcionado.',
                previous: $e
            );
        }

        $this->assertCertificateType($credential, $expectedType);

        $validFrom = Carbon::instance($certificate->validFromDateTime());
        $validTo = Carbon::instance($certificate->validToDateTime());
        $now = now();

        if ($now->lt($validFrom)) {
            throw new SatCertificateException(
                "El certificado aún no inicia su vigencia (válido a partir del {$validFrom->format('d/m/Y')})."
            );
        }

        if ($now->gt($validTo)) {
            throw new SatCertificateException(
                "El certificado está vencido (expiró el {$validTo->format('d/m/Y')})."
            );
        }

        $certRfc = strtoupper(trim($certificate->rfc()));
        $normalizedExpectedRfc = $expectedRfc !== null ? strtoupper(trim($expectedRfc)) : '';

        if ($certRfc !== '' && $normalizedExpectedRfc !== '' && $certRfc !== $normalizedExpectedRfc) {
            throw new SatCertificateException(
                "El RFC del certificado ({$certRfc}) no coincide con el RFC del contribuyente ({$normalizedExpectedRfc})."
            );
        }

        $serialNumberObj = $certificate->serialNumber();
        $serialNumber = $serialNumberObj->bytesArePrintable()
            ? $serialNumberObj->bytes()
            : $serialNumberObj->decimal();

        return [
            'rfc' => $certRfc,
            'legal_name' => $certificate->legalName(),
            'serial_number' => $serialNumber,
            'valid_from' => $validFrom,
            'valid_to' => $validTo,
            'type' => $expectedType,
            'credential' => $credential,
        ];
    }

    /**
     * Validate and store a user's FIEL or CSD in private per-user storage.
     *
     * @return array{
     *     rfc: string,
     *     legal_name: string,
     *     serial_number: string,
     *     valid_from: Carbon,
     *     valid_to: Carbon,
     *     type: string,
     *     credential: Credential
     * }
     *
     * @throws SatCertificateException
     */
    public function storeForUser(
        User $user,
        string $type,
        string $cerContents,
        string $keyContents,
        string $password,
        ?string $expectedRfc = null
    ): array {
        $metadata = $this->validateAndParse(
            $cerContents,
            $keyContents,
            $password,
            $type,
            $expectedRfc ?? $user->rfc
        );

        $basePath = $this->userDirectory($user, $type);
        $cerPath = "{$basePath}/certificado.cer";
        $keyPath = "{$basePath}/llave.key";

        $disk = Storage::disk(self::DISK);
        $disk->put($cerPath, $cerContents);
        $disk->put($keyPath, $keyContents);

        if ($type === self::TYPE_FIEL) {
            User::whereKey($user->id)->update([
                'fiel_cer_path' => $cerPath,
                'fiel_key_path' => $keyPath,
                'fiel_password' => Crypt::encryptString($password),
                'fiel_configurada' => true,
                'fiel_vigencia' => $metadata['valid_to'],
            ]);
        } else {
            User::whereKey($user->id)->update([
                'csd_cer_path' => $cerPath,
                'csd_key_path' => $keyPath,
                'csd_password' => Crypt::encryptString($password),
                'csd_numero_serie' => $metadata['serial_number'],
                'csd_configurado' => true,
                'csd_vigencia' => $metadata['valid_to'],
            ]);
        }

        $user->refresh();

        return $metadata;
    }

    /**
     * Verify a user's stored FIEL or CSD on disk, including a cryptographic sign/verify check.
     *
     * @return array{
     *     rfc: string,
     *     legal_name: string,
     *     serial_number: string,
     *     valid_from: Carbon,
     *     valid_to: Carbon,
     *     type: string,
     *     credential: Credential
     * }
     *
     * @throws SatCertificateException
     */
    public function verifyStoredForUser(User $user, string $type): array
    {
        $isFiel = $type === self::TYPE_FIEL;
        $cerPath = $isFiel ? $user->fiel_cer_path : $user->csd_cer_path;
        $keyPath = $isFiel ? $user->fiel_key_path : $user->csd_key_path;
        $label = $isFiel ? 'e.Firma (FIEL)' : 'CSD';

        try {
            $password = $isFiel ? $user->fiel_password : $user->csd_password;
        } catch (DecryptException $e) {
            throw new SatCertificateException(
                "No se pudo descifrar la contraseña almacenada de {$label} (posible cambio de APP_KEY). Vuelve a cargar tus archivos.",
                previous: $e
            );
        }

        if (empty($cerPath) || empty($keyPath) || empty($password)) {
            throw new SatCertificateException(
                "No hay archivos .cer/.key de {$label} cargados para este usuario. Sube tus certificados reales para verificarlos."
            );
        }

        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($cerPath) || ! $disk->exists($keyPath)) {
            throw new SatCertificateException(
                "Los archivos de {$label} registrados no se encuentran en el almacenamiento privado. Vuelve a subirlos."
            );
        }

        $metadata = $this->validateAndParse(
            $disk->get($cerPath) ?? '',
            $disk->get($keyPath) ?? '',
            $password,
            $type,
            $user->rfc
        );

        $challenge = 'easyTax-sat-verification-'.$user->id;
        $signature = $metadata['credential']->sign($challenge);

        if (! $metadata['credential']->verify($challenge, $signature)) {
            throw new SatCertificateException(
                "Falló la prueba de firma criptográfica con el certificado {$label}."
            );
        }

        return $metadata;
    }

    public function hasStoredFiles(User $user, string $type): bool
    {
        $cerPath = $type === self::TYPE_FIEL ? $user->fiel_cer_path : $user->csd_cer_path;
        $keyPath = $type === self::TYPE_FIEL ? $user->fiel_key_path : $user->csd_key_path;

        if (empty($cerPath) || empty($keyPath)) {
            return false;
        }

        $disk = Storage::disk(self::DISK);

        return $disk->exists($cerPath) && $disk->exists($keyPath);
    }

    public function deleteForUser(User $user, string $type): void
    {
        $disk = Storage::disk(self::DISK);
        $disk->deleteDirectory($this->userDirectory($user, $type));

        if ($type === self::TYPE_FIEL) {
            User::whereKey($user->id)->update([
                'fiel_cer_path' => null,
                'fiel_key_path' => null,
                'fiel_password' => null,
                'fiel_configurada' => false,
                'fiel_vigencia' => null,
            ]);
        } else {
            User::whereKey($user->id)->update([
                'csd_cer_path' => null,
                'csd_key_path' => null,
                'csd_password' => null,
                'csd_numero_serie' => null,
                'csd_configurado' => false,
                'csd_vigencia' => null,
            ]);
        }

        $user->refresh();
    }

    private function assertCertificateType(Credential $credential, string $expectedType): void
    {
        if ($expectedType === self::TYPE_FIEL && ! $credential->isFiel()) {
            throw new SatCertificateException(
                'El certificado subido corresponde a un CSD (Sello Digital), no a una e.Firma (FIEL).'
            );
        }

        if ($expectedType === self::TYPE_CSD && ! $credential->isCsd()) {
            throw new SatCertificateException(
                'El certificado subido corresponde a una e.Firma (FIEL), no a un CSD (Certificado de Sello Digital).'
            );
        }
    }

    private function userDirectory(User $user, string $type): string
    {
        return "certificates/users/{$user->id}/{$type}";
    }
}
