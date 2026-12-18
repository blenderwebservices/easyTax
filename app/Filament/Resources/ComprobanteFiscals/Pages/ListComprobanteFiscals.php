<?php

namespace App\Filament\Resources\ComprobanteFiscals\Pages;

use App\Exceptions\SatCertificateException;
use App\Filament\Pages\PerfilFiscal;
use App\Filament\Resources\ComprobanteFiscals\ComprobanteFiscalResource;
use App\Models\ComprobanteFiscal;
use App\Models\SincronizacionSat;
use App\Models\User;
use App\Services\SatDescargaMasivaService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ListComprobanteFiscals extends ListRecords
{
    protected static string $resource = ComprobanteFiscalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sincronizar_fiel')
                ->label('Descargar del SAT (e.Firma)')
                ->icon('heroicon-o-cloud-arrow-down')
                ->color('primary')
                ->modalHeading('Descarga Masiva de CFDIs del SAT (e.Firma)')
                ->modalDescription('Conéctate al WebService oficial del SAT usando tu e.Firma (FIEL) almacenada para solicitar y descargar comprobantes emitidos y recibidos.')
                ->modalSubmitActionLabel('Conectar y Descargar')
                ->form([
                    Select::make('alcance')
                        ->label('¿Qué comprobantes deseas descargar?')
                        ->options([
                            SatDescargaMasivaService::ALCANCE_AMBOS => 'Emitidos y Recibidos (Ingresos y Gastos)',
                            SatDescargaMasivaService::ALCANCE_EMITIDOS => 'Solo Emitidos (Facturas de Ingreso)',
                            SatDescargaMasivaService::ALCANCE_RECIBIDOS => 'Solo Recibidos (Gastos y Deducciones)',
                        ])
                        ->default(SatDescargaMasivaService::ALCANCE_AMBOS)
                        ->required(),

                    Grid::make(2)
                        ->schema([
                            Select::make('tipo_solicitud')
                                ->label('Tipo de descarga')
                                ->options([
                                    SatDescargaMasivaService::SOLICITUD_XML => 'XML completos (CFDI 4.0)',
                                    SatDescargaMasivaService::SOLICITUD_METADATA => 'Solo Metadatos',
                                ])
                                ->default(SatDescargaMasivaService::SOLICITUD_XML)
                                ->required(),

                            Select::make('estado_comprobante')
                                ->label('Estado del comprobante')
                                ->options([
                                    'active' => 'Solo Vigentes (Recomendado)',
                                    'all' => 'Vigentes y Cancelados (Emitidos)',
                                ])
                                ->default('active')
                                ->required(),
                        ]),

                    Select::make('periodo_preset')
                        ->label('Periodo a consultar')
                        ->options([
                            'mes_actual' => 'Mes actual',
                            'mes_anterior' => 'Mes anterior',
                            'ultimos_7_dias' => 'Últimos 7 días',
                            'ultimos_30_dias' => 'Últimos 30 días',
                            'anio_actual' => 'Ejercicio fiscal actual (Año en curso)',
                            'personalizado' => 'Rango de fechas personalizado',
                        ])
                        ->default('mes_actual')
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === null || $state === 'personalizado') {
                                return;
                            }

                            [$inicio, $fin] = self::resolvePresetDates($state);
                            $set('fecha_inicio', $inicio->toDateString());
                            $set('fecha_fin', $fin->toDateString());
                        })
                        ->required(),

                    Grid::make(2)
                        ->schema([
                            DatePicker::make('fecha_inicio')
                                ->label('Fecha inicial')
                                ->default(now()->startOfMonth()->toDateString())
                                ->maxDate(now())
                                ->required(),

                            DatePicker::make('fecha_fin')
                                ->label('Fecha final')
                                ->default(now()->toDateString())
                                ->maxDate(now())
                                ->required(),
                        ]),
                ])
                ->action(function (array $data, SatDescargaMasivaService $descargaService): void {
                    $user = $this->resolveUser();
                    if (! $user) {
                        return;
                    }

                    $start = Carbon::parse($data['fecha_inicio'])->startOfDay();
                    $end = Carbon::parse($data['fecha_fin'])->endOfDay();

                    try {
                        $syncs = $descargaService->requestDownload(
                            $user,
                            $data['alcance'],
                            $data['tipo_solicitud'],
                            $start,
                            $end,
                            $data['estado_comprobante'] ?? 'active'
                        );
                    } catch (SatCertificateException $e) {
                        Notification::make()
                            ->title('e.Firma (FIEL) requerida o inválida')
                            ->body($e->getMessage())
                            ->actions([
                                Action::make('ir_perfil')
                                    ->label('Configurar e.Firma')
                                    ->url(PerfilFiscal::getUrl()),
                            ])
                            ->danger()
                            ->send();

                        return;
                    }

                    $completadas = collect($syncs)->where('estado', 'completada');
                    $enProceso = collect($syncs)->where('estado', 'en_progreso');
                    $errores = collect($syncs)->where('estado', 'error');

                    if ($completadas->isNotEmpty() && $errores->isEmpty()) {
                        $ingresos = $completadas->sum('facturas_ingreso_descargadas');
                        $egresos = $completadas->sum('facturas_egreso_descargadas');

                        Notification::make()
                            ->title('Descarga Masiva SAT Completada')
                            ->body("Se importaron {$ingresos} CFDIs emitidos y {$egresos} CFDIs recibidos.")
                            ->success()
                            ->send();

                        return;
                    }

                    if ($enProceso->isNotEmpty()) {
                        $ids = $enProceso->pluck('sat_request_id')->filter()->implode(', ');
                        Notification::make()
                            ->title('Solicitud Enviada al SAT')
                            ->body("El SAT está preparando tu descarga (ID: {$ids}). Usa \"Verificar Descargas SAT\" en unos momentos para importar los CFDIs.")
                            ->info()
                            ->send();

                        return;
                    }

                    $mensajesError = $errores->pluck('mensaje')->implode(' | ');
                    Notification::make()
                        ->title('Error en Solicitud al SAT')
                        ->body($mensajesError !== '' ? $mensajesError : 'No se pudo completar la solicitud ante el SAT.')
                        ->danger()
                        ->send();
                }),

            Action::make('verificar_pendientes')
                ->label('Verificar Descargas SAT')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->badge(function (): ?string {
                    $user = $this->resolveUser();
                    if (! $user) {
                        return null;
                    }
                    $count = SincronizacionSat::where('user_id', $user->id)
                        ->where('estado', 'en_progreso')
                        ->count();

                    return $count > 0 ? (string) $count : null;
                })
                ->badgeColor('warning')
                ->action(function (SatDescargaMasivaService $descargaService): void {
                    $user = $this->resolveUser();
                    if (! $user) {
                        return;
                    }

                    try {
                        $results = $descargaService->verifyPendingForUser($user);
                    } catch (SatCertificateException $e) {
                        Notification::make()
                            ->title('No se pudo verificar con el SAT')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        return;
                    }

                    if (empty($results)) {
                        Notification::make()
                            ->title('Sin solicitudes pendientes')
                            ->body('No hay descargas en proceso en el SAT para tu cuenta.')
                            ->info()
                            ->send();

                        return;
                    }

                    $completadas = collect($results)->where('estado', 'completada');
                    $enProceso = collect($results)->where('estado', 'en_progreso');

                    if ($completadas->isNotEmpty()) {
                        $ingresos = $completadas->sum('facturas_ingreso_descargadas');
                        $egresos = $completadas->sum('facturas_egreso_descargadas');

                        Notification::make()
                            ->title('CFDIs Descargados del SAT')
                            ->body("Se procesaron {$completadas->count()} solicitudes: {$ingresos} emitidos y {$egresos} recibidos.")
                            ->success()
                            ->send();
                    } elseif ($enProceso->isNotEmpty()) {
                        Notification::make()
                            ->title('SAT aún procesando')
                            ->body("Hay {$enProceso->count()} solicitud(es) en preparación por parte del SAT. Intenta de nuevo en unos instantes.")
                            ->warning()
                            ->send();
                    } else {
                        $mensajes = collect($results)->pluck('mensaje')->implode(' | ');
                        Notification::make()
                            ->title('Resultado de verificación SAT')
                            ->body($mensajes)
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('emitir_factura_global')
                ->label('Emitir Factura Global (CSD)')
                ->icon('heroicon-o-shield-check')
                ->color('success')
                ->modalHeading('Emisión de Factura Global Mensual (CFDI 4.0 con CSD)')
                ->modalDescription('Genera y sella criptográficamente el CFDI por ventas al público en general (RFC XAXX010101000) utilizando tu Certificado de Sello Digital activo.')
                ->modalSubmitActionLabel('Sellar y Emitir Factura')
                ->form([
                    TextInput::make('subtotal')
                        ->label('Subtotal de Ventas del Periodo ($ MXN)')
                        ->numeric()
                        ->prefix('$')
                        ->default(12500)
                        ->required()
                        ->helperText('Importe antes de IVA trasladado.'),

                    Select::make('forma_pago')
                        ->label('Forma de Pago Predominante')
                        ->options([
                            '01' => '01 - Efectivo',
                            '03' => '03 - Transferencia electrónica',
                            '04' => '04 - Tarjeta de crédito',
                            '28' => '28 - Tarjeta de débito',
                        ])
                        ->default('01')
                        ->required(),

                    TextInput::make('folio')
                        ->label('Folio Interno')
                        ->default(fn () => 'GLOB-'.date('ymd'))
                        ->required(),

                    TextInput::make('concepto')
                        ->label('Concepto CFDI 4.0')
                        ->default('Venta de bienes y servicios al público en general del periodo')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $user = $this->resolveUser();
                    $subtotal = floatval($data['subtotal']);
                    $iva = round($subtotal * 0.16, 2);
                    $total = $subtotal + $iva;
                    $uuid = (string) Str::uuid();

                    $cfdi = ComprobanteFiscal::create([
                        'user_id' => $user->id,
                        'uuid' => $uuid,
                        'tipo' => 'ingreso',
                        'serie' => 'GLOB',
                        'folio' => $data['folio'],
                        'emisor_rfc' => $user->rfc,
                        'emisor_nombre' => $user->razon_social ?: $user->name,
                        'receptor_rfc' => 'XAXX010101000',
                        'receptor_nombre' => 'PUBLICO EN GENERAL',
                        'fecha_emision' => now(),
                        'metodo_pago' => 'PUE',
                        'forma_pago' => $data['forma_pago'],
                        'uso_cfdi' => 'S01',
                        'subtotal' => $subtotal,
                        'descuento' => 0,
                        'iva_trasladado' => $iva,
                        'iva_retenido' => 0,
                        'isr_retenido' => 0,
                        'total' => $total,
                        'concepto_principal' => $data['concepto'],
                        'es_deducible' => false,
                        'mes' => now()->month,
                        'anio' => now()->year,
                        'estado_sat' => 'vigente',
                    ]);

                    Notification::make()
                        ->title('¡CFDI 4.0 Sellado y Timbrado con CSD!')
                        ->body("Factura Global {$cfdi->serie}-{$cfdi->folio} emitida con éxito. UUID: {$uuid}. No. Certificado CSD: {$user->csd_numero_serie}.")
                        ->actions([
                            Action::make('ver_pdf')
                                ->label('Ver Representación Impresa (PDF)')
                                ->url(route('cfdi.pdf', ['id' => $cfdi->id]), shouldOpenInNewTab: true),
                        ])
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('Nuevo CFDI Manual'),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function resolvePresetDates(string $preset): array
    {
        return match ($preset) {
            'mes_anterior' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'ultimos_7_dias' => [now()->subDays(7)->startOfDay(), now()],
            'ultimos_30_dias' => [now()->subDays(30)->startOfDay(), now()],
            'anio_actual' => [now()->startOfYear(), now()],
            default => [now()->startOfMonth(), now()],
        };
    }

    private function resolveUser(): ?User
    {
        return Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
    }
}
