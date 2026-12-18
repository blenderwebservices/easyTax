<?php

namespace Tests\Feature;

use App\Filament\Pages\DocumentosFiscales;
use App\Models\DeclaracionMensual;
use App\Models\DocumentoFiscal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DocumentosFiscalesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_documentos_fiscales_page_renders_empty_state_before_any_request(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'razon_social' => 'JUAN PEREZ ASOCIADOS',
            'regimen_fiscal' => 'actividad_empresarial',
        ]);

        $response = $this->actingAs($user)->get('/admin/documentos-fiscales');

        $response->assertOk();
        $response->assertSee('Constancia de Situación Fiscal');
        $response->assertSee('Opinión de Cumplimiento (32-D)');
        $response->assertSee('Aún no hay una versión almacenada');
        $response->assertDontSee('Descargar Última Versión (PDF)');
    }

    public function test_requesting_constancia_stores_valid_pdf_and_downloads_latest_version(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'razon_social' => 'JUAN PEREZ ASOCIADOS',
            'codigo_postal' => '06600',
            'regimen_fiscal' => 'actividad_empresarial',
        ]);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarConstancia')
            ->assertSet('constancia.version', 1);

        $documento = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', DocumentoFiscal::TIPO_CONSTANCIA)
            ->firstOrFail();

        $this->assertSame(1, $documento->version);
        Storage::disk('local')->assertExists($documento->archivo_path);

        $downloadResponse = $this->actingAs($user)->get(route('documentos-fiscales.descargar', [
            'tipo' => DocumentoFiscal::TIPO_CONSTANCIA,
            'folio' => $documento->folio,
        ]));

        $downloadResponse->assertOk();
        $downloadResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $downloadResponse->streamedContent());
    }

    public function test_requesting_new_version_purges_previous_file_and_returns_404_for_previous_folio(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'razon_social' => 'JUAN PEREZ ASOCIADOS',
        ]);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarConstancia');

        $primeraVersion = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', DocumentoFiscal::TIPO_CONSTANCIA)
            ->firstOrFail();

        $primerFolio = $primeraVersion->folio;
        $primerPath = $primeraVersion->archivo_path;
        Storage::disk('local')->assertExists($primerPath);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarConstancia')
            ->assertSet('constancia.version', 2);

        $this->assertDatabaseCount('documentos_fiscales', 1);

        $segundaVersion = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', DocumentoFiscal::TIPO_CONSTANCIA)
            ->firstOrFail();

        $this->assertSame(2, $segundaVersion->version);
        $this->assertNotSame($primerFolio, $segundaVersion->folio);

        Storage::disk('local')->assertMissing($primerPath);
        Storage::disk('local')->assertExists($segundaVersion->archivo_path);

        $archivosAlmacenados = Storage::disk('local')->allFiles(
            "documentos-fiscales/users/{$user->id}/".DocumentoFiscal::TIPO_CONSTANCIA
        );
        $this->assertCount(1, $archivosAlmacenados);

        $this->actingAs($user)
            ->get(route('documentos-fiscales.descargar', [
                'tipo' => DocumentoFiscal::TIPO_CONSTANCIA,
                'folio' => $primerFolio,
            ]))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('documentos-fiscales.vista', [
                'tipo' => DocumentoFiscal::TIPO_CONSTANCIA,
                'folio' => $primerFolio,
            ]))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('documentos-fiscales.descargar', [
                'tipo' => DocumentoFiscal::TIPO_CONSTANCIA,
                'folio' => $segundaVersion->folio,
            ]))
            ->assertOk();
    }

    public function test_opinion_cumplimiento_updates_from_negativa_to_positiva_and_keeps_only_latest(): void
    {
        $this->travelTo('2026-12-18 12:00:00');

        $user = User::factory()->create([
            'rfc' => 'LOPM920314YY1',
            'razon_social' => 'MARIA LOPEZ SERVICIOS TI',
            'regimen_fiscal' => 'resico',
        ]);

        $declaracionPendiente = DeclaracionMensual::create([
            'user_id' => $user->id,
            'folio_declaracion' => 'DEC-202610-0099',
            'mes' => 10,
            'anio' => 2026,
            'regimen_fiscal' => 'resico',
            'tipo_declaracion' => 'normal',
            'ingresos_totales' => 50000.00,
            'estado' => 'borrador',
        ]);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarOpinion')
            ->assertSet('opinion.version', 1)
            ->assertSet('opinion.sentido', 'negativa');

        $primeraOpinion = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', DocumentoFiscal::TIPO_OPINION)
            ->firstOrFail();

        $primerPath = $primeraOpinion->archivo_path;

        $declaracionPendiente->update([
            'estado' => 'presentada',
            'folio_recepcion_sat' => 'OP-12345678',
            'fecha_presentacion' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarOpinion')
            ->assertSet('opinion.version', 2)
            ->assertSet('opinion.sentido', 'positiva');

        $this->assertDatabaseCount('documentos_fiscales', 1);
        Storage::disk('local')->assertMissing($primerPath);

        $segundaOpinion = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', DocumentoFiscal::TIPO_OPINION)
            ->firstOrFail();

        $this->assertSame('positiva', $segundaOpinion->sentido);
        Storage::disk('local')->assertExists($segundaOpinion->archivo_path);

        $vistaResponse = $this->actingAs($user)->get(route('documentos-fiscales.vista', [
            'tipo' => DocumentoFiscal::TIPO_OPINION,
            'folio' => $segundaOpinion->folio,
        ]));

        $vistaResponse->assertOk();
        $vistaResponse->assertSee('SENTIDO DE LA OPINIÓN: POSITIVA');
    }

    public function test_returns_404_when_another_user_requests_document_download_or_preview(): void
    {
        $propietario = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $otroUsuario = User::factory()->create(['rfc' => 'LOPM920314YY1']);

        Livewire::actingAs($propietario)
            ->test(DocumentosFiscales::class)
            ->call('solicitarConstancia');

        $documento = DocumentoFiscal::query()->where('user_id', $propietario->id)->firstOrFail();

        $this->actingAs($otroUsuario)
            ->get(route('documentos-fiscales.descargar', [
                'tipo' => $documento->tipo,
                'folio' => $documento->folio,
            ]))
            ->assertNotFound();

        $this->actingAs($otroUsuario)
            ->get(route('documentos-fiscales.vista', [
                'tipo' => $documento->tipo,
                'folio' => $documento->folio,
            ]))
            ->assertNotFound();
    }

    public function test_stores_at_most_one_constancia_and_one_opinion_after_multiple_requests(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);

        Livewire::actingAs($user)
            ->test(DocumentosFiscales::class)
            ->call('solicitarConstancia')
            ->call('solicitarOpinion')
            ->call('solicitarConstancia')
            ->call('solicitarOpinion');

        $this->assertSame(2, DocumentoFiscal::query()->where('user_id', $user->id)->count());

        $todosLosArchivos = Storage::disk('local')->allFiles("documentos-fiscales/users/{$user->id}");
        $this->assertCount(2, $todosLosArchivos);
    }
}
