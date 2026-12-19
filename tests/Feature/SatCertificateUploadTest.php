<?php

namespace Tests\Feature;

use App\Exceptions\SatCertificateException;
use App\Filament\Pages\PerfilFiscal;
use App\Models\User;
use App\Services\SatCertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SatCertificateUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_stores_and_verifies_valid_fiel_and_csd_per_user(): void
    {
        $userA = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $userB = User::factory()->create(['rfc' => 'LOPM920314YY1']);

        $fielA = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'FielPassword1!');
        $csdA = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: true, password: 'CsdPassword1!');
        $fielB = $this->generateSatKeyPair('LOPM920314YY1', isCsd: false, password: 'FielPasswordB!');

        $service = app(SatCertificateService::class);

        $fielMeta = $service->storeForUser(
            $userA,
            SatCertificateService::TYPE_FIEL,
            $fielA['cer'],
            $fielA['key'],
            'FielPassword1!'
        );

        $csdMeta = $service->storeForUser(
            $userA,
            SatCertificateService::TYPE_CSD,
            $csdA['cer'],
            $csdA['key'],
            'CsdPassword1!'
        );

        $service->storeForUser(
            $userB,
            SatCertificateService::TYPE_FIEL,
            $fielB['cer'],
            $fielB['key'],
            'FielPasswordB!'
        );

        $userA->refresh();
        $userB->refresh();

        $this->assertTrue($userA->fiel_configurada);
        $this->assertEquals("certificates/users/{$userA->id}/fiel/certificado.cer", $userA->fiel_cer_path);
        $this->assertEquals("certificates/users/{$userA->id}/fiel/llave.key", $userA->fiel_key_path);
        $this->assertEquals('FielPassword1!', $userA->fiel_password);
        $this->assertTrue($userA->fiel_vigencia->isFuture());
        Storage::disk('local')->assertExists($userA->fiel_cer_path);
        Storage::disk('local')->assertExists($userA->fiel_key_path);

        $this->assertTrue($userA->csd_configurado);
        $this->assertEquals($csdMeta['serial_number'], $userA->csd_numero_serie);
        $this->assertEquals("certificates/users/{$userA->id}/csd/certificado.cer", $userA->csd_cer_path);
        Storage::disk('local')->assertExists($userA->csd_cer_path);
        Storage::disk('local')->assertExists($userA->csd_key_path);

        $this->assertEquals("certificates/users/{$userB->id}/fiel/certificado.cer", $userB->fiel_cer_path);
        Storage::disk('local')->assertExists($userB->fiel_cer_path);

        // Verify cryptographic sign/verify roundtrip on stored files
        $verifiedFiel = $service->verifyStoredForUser($userA, SatCertificateService::TYPE_FIEL);
        $this->assertEquals($fielMeta['serial_number'], $verifiedFiel['serial_number']);

        $verifiedCsd = $service->verifyStoredForUser($userA, SatCertificateService::TYPE_CSD);
        $this->assertEquals($csdMeta['serial_number'], $verifiedCsd['serial_number']);

        // Deleting user A's FIEL leaves user B's FIEL untouched
        $service->deleteForUser($userA, SatCertificateService::TYPE_FIEL);
        $userA->refresh();
        $this->assertFalse($userA->fiel_configurada);
        $this->assertNull($userA->fiel_cer_path);
        Storage::disk('local')->assertMissing("certificates/users/{$userA->id}/fiel/certificado.cer");
        Storage::disk('local')->assertExists($userB->fiel_cer_path);
    }

    public function test_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $fiel = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'CorrectPassword');

        $this->expectException(SatCertificateException::class);
        $this->expectExceptionMessage('llave privada');

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            $fiel['cer'],
            $fiel['key'],
            'WrongPassword'
        );
    }

    public function test_rejects_mismatched_key_pair(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $fiel1 = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'Pass1');
        $fiel2 = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'Pass2');

        $this->expectException(SatCertificateException::class);
        $this->expectExceptionMessage('no corresponde al certificado');

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            $fiel1['cer'],
            $fiel2['key'],
            'Pass2'
        );
    }

    public function test_rejects_csd_uploaded_as_fiel_and_fiel_uploaded_as_csd(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $csd = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: true, password: 'Pass1');
        $fiel = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'Pass2');

        $service = app(SatCertificateService::class);

        try {
            $service->storeForUser($user, SatCertificateService::TYPE_FIEL, $csd['cer'], $csd['key'], 'Pass1');
            $this->fail('Expected SatCertificateException when uploading CSD as FIEL.');
        } catch (SatCertificateException $e) {
            $this->assertStringContainsString('CSD', $e->getMessage());
        }

        try {
            $service->storeForUser($user, SatCertificateService::TYPE_CSD, $fiel['cer'], $fiel['key'], 'Pass2');
            $this->fail('Expected SatCertificateException when uploading FIEL as CSD.');
        } catch (SatCertificateException $e) {
            $this->assertStringContainsString('FIEL', $e->getMessage());
        }
    }

    public function test_rejects_expired_certificate(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $cert = $this->generateSatKeyPair(
            'PEAJ890521XXX',
            isCsd: false,
            password: 'Pass1',
            days: 30
        );

        $this->travel(45)->days();

        $this->expectException(SatCertificateException::class);
        $this->expectExceptionMessage('vencido');

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            $cert['cer'],
            $cert['key'],
            'Pass1'
        );
    }

    public function test_rejects_certificate_with_different_rfc(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $otherRfc = $this->generateSatKeyPair('LOPM920314YY1', isCsd: false, password: 'Pass1');

        $this->expectException(SatCertificateException::class);
        $this->expectExceptionMessage('RFC del certificado');

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            $otherRfc['cer'],
            $otherRfc['key'],
            'Pass1'
        );
    }

    public function test_perfil_fiscal_livewire_uploads_validates_and_deletes_fiel_and_csd(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'regimen_fiscal' => 'resico',
            'fiel_configurada' => false,
            'csd_configurado' => false,
        ]);

        $fiel = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'FielSecret99');
        $csd = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: true, password: 'CsdSecret99');

        $fielCerUpload = UploadedFile::fake()->createWithContent('fiel.cer', $fiel['cer']);
        $fielKeyUpload = UploadedFile::fake()->createWithContent('fiel.key', $fiel['key']);
        $csdCerUpload = UploadedFile::fake()->createWithContent('csd.cer', $csd['cer']);
        $csdKeyUpload = UploadedFile::fake()->createWithContent('csd.key', $csd['key']);

        Livewire::actingAs($user)
            ->test(PerfilFiscal::class)
            ->set('fiel_cer', $fielCerUpload)
            ->set('fiel_key', $fielKeyUpload)
            ->set('fiel_password', 'FielSecret99')
            ->call('cargarFiel')
            ->assertHasNoErrors()
            ->set('csd_cer', $csdCerUpload)
            ->set('csd_key', $csdKeyUpload)
            ->set('csd_password', 'CsdSecret99')
            ->call('cargarCsd')
            ->assertHasNoErrors()
            ->call('probarConexionFiel')
            ->call('probarSelladoCsd');

        $user->refresh();
        $this->assertTrue($user->fiel_configurada);
        $this->assertTrue($user->csd_configurado);
        $this->assertNotEmpty($user->csd_numero_serie);
        Storage::disk('local')->assertExists("certificates/users/{$user->id}/fiel/certificado.cer");
        Storage::disk('local')->assertExists("certificates/users/{$user->id}/csd/certificado.cer");

        Livewire::actingAs($user)
            ->test(PerfilFiscal::class)
            ->call('eliminarFiel')
            ->call('eliminarCsd');

        $user->refresh();
        $this->assertFalse($user->fiel_configurada);
        $this->assertFalse($user->csd_configurado);
        Storage::disk('local')->assertMissing("certificates/users/{$user->id}/fiel/certificado.cer");
        Storage::disk('local')->assertMissing("certificates/users/{$user->id}/csd/certificado.cer");
    }

    public function test_overwrites_stale_password_encrypted_with_different_app_key(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        User::whereKey($user->id)->update([
            'fiel_password' => 'eyJpdiI6ImZha2UiLCJ2YWx1ZSI6ImZha2UiLCJtYWMiOiJpbnZhbGlkIn0=',
        ]);
        $user->refresh();

        $fiel = $this->generateSatKeyPair('PEAJ890521XXX', isCsd: false, password: 'NewValidPassword1!');

        $service = app(SatCertificateService::class);
        $service->storeForUser($user, SatCertificateService::TYPE_FIEL, $fiel['cer'], $fiel['key'], 'NewValidPassword1!');

        $user->refresh();
        $this->assertEquals('NewValidPassword1!', $user->fiel_password);
        $this->assertTrue($user->fiel_configurada);
    }

    /**
     * Generate a real X.509 certificate (.cer) and encrypted PKCS#8 private key (.key)
     * with SAT-compatible subject attributes (x500UniqueIdentifier for RFC, OU for CSD).
     *
     * @return array{cer: string, key: string}
     */
    private function generateSatKeyPair(
        string $rfc,
        bool $isCsd,
        string $password,
        int $days = 365
    ): array {
        $tmpDir = sys_get_temp_dir().'/easytax_cert_'.uniqid('', true);
        mkdir($tmpDir, 0700, true);

        $rawKeyPath = "{$tmpDir}/raw.key";
        $encKeyPath = "{$tmpDir}/enc.key";
        $csrPath = "{$tmpDir}/req.csr";
        $cerPath = "{$tmpDir}/cert.cer";
        $cnfPath = "{$tmpDir}/openssl.cnf";

        $ouLine = $isCsd ? "organizationalUnitName = Sucursal Principal\n" : '';
        $cnf = <<<CONF
[ req ]
distinguished_name = req_distinguished_name
prompt = no

[ req_distinguished_name ]
commonName = CONTRIBUYENTE PRUEBA
{$ouLine}x500UniqueIdentifier = {$rfc} / 000000000000000000
CONF;
        file_put_contents($cnfPath, $cnf);

        $serial = random_int(100000, 999999);

        $commands = [
            sprintf('openssl genrsa -out %s 2048 2>/dev/null', escapeshellarg($rawKeyPath)),
            sprintf(
                'openssl pkcs8 -topk8 -inform PEM -outform DER -v2 aes-256-cbc -in %s -out %s -passout pass:%s 2>/dev/null',
                escapeshellarg($rawKeyPath),
                escapeshellarg($encKeyPath),
                escapeshellarg($password)
            ),
            sprintf(
                'openssl req -new -key %s -out %s -config %s 2>/dev/null',
                escapeshellarg($rawKeyPath),
                escapeshellarg($csrPath),
                escapeshellarg($cnfPath)
            ),
            sprintf(
                'openssl x509 -req -in %s -signkey %s -out %s -outform DER -set_serial %d -days %d 2>/dev/null',
                escapeshellarg($csrPath),
                escapeshellarg($rawKeyPath),
                escapeshellarg($cerPath),
                $serial,
                $days
            ),
        ];

        foreach ($commands as $cmd) {
            exec($cmd, $output, $exitCode);
            $this->assertSame(0, $exitCode, "OpenSSL command failed: {$cmd}");
        }

        $cer = (string) file_get_contents($cerPath);
        $key = (string) file_get_contents($encKeyPath);

        array_map('unlink', glob("{$tmpDir}/*") ?: []);
        rmdir($tmpDir);

        return ['cer' => $cer, 'key' => $key];
    }
}
