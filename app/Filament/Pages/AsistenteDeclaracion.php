<?php

namespace App\Filament\Pages;

use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class AsistenteDeclaracion extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Asistente de Declaración';

    protected static ?string $title = 'Asistente de Declaración Mensual SAT';

    protected static string|UnitEnum|null $navigationGroup = 'Gestión Fiscal';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.asistente-declaracion';

    // Wizard state
    public int $step = 1;

    public string $regimen = 'actividad_empresarial';

    public int $mes = 10;

    public int $anio = 2026;

    // Financial values
    public float $ingresosTotales = 150000.00;

    public float $deduccionesTotales = 85000.00;

    public float $retenciones = 5000.00;

    public int $numFacturasEmitidas = 42;

    public int $numFacturasRecibidas = 18;

    // Calculation results
    public float $baseGravable = 0.00;

    public float $isrDeterminado = 0.00;

    public float $isrAPagar = 0.00;

    public float $ivaTrasladado = 0.00;

    public float $ivaAcreditable = 0.00;

    public float $ivaAPagar = 0.00;

    public float $totalAPagar = 0.00;

    // Submission outcome
    public ?string $folioRecepcion = null;

    public ?string $lineaCaptura = null;

    public ?string $fechaPresentacion = null;

    public ?string $fechaLimitePago = null;

    public ?int $declaracionGuardadaId = null;

    public function mount(): void
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        if ($user) {
            $this->regimen = $user->regimen_fiscal ?? 'actividad_empresarial';

            // Cargar cifras reales desde la BD de comprobantes
            $ingresosDb = ComprobanteFiscal::where('user_id', $user->id)
                ->where('tipo', 'ingreso')
                ->where('mes', $this->mes)
                ->where('anio', $this->anio)
                ->sum('subtotal');

            $deduccionesDb = ComprobanteFiscal::where('user_id', $user->id)
                ->where('tipo', 'egreso')
                ->where('es_deducible', true)
                ->where('mes', $this->mes)
                ->where('anio', $this->anio)
                ->sum('subtotal');

            $retencionesDb = ComprobanteFiscal::where('user_id', $user->id)
                ->where('tipo', 'ingreso')
                ->where('mes', $this->mes)
                ->where('anio', $this->anio)
                ->sum('isr_retenido');

            $countEmitidas = ComprobanteFiscal::where('user_id', $user->id)
                ->where('tipo', 'ingreso')
                ->where('mes', $this->mes)
                ->where('anio', $this->anio)
                ->count();

            $countRecibidas = ComprobanteFiscal::where('user_id', $user->id)
                ->where('tipo', 'egreso')
                ->where('mes', $this->mes)
                ->where('anio', $this->anio)
                ->count();

            if ($ingresosDb > 0) {
                $this->ingresosTotales = round($ingresosDb, 2);
            }
            if ($deduccionesDb > 0) {
                $this->deduccionesTotales = round($deduccionesDb, 2);
            }
            if ($retencionesDb > 0) {
                $this->retenciones = round($retencionesDb, 2);
            }
            if ($countEmitidas > 0) {
                $this->numFacturasEmitidas = $countEmitidas;
            }
            if ($countRecibidas > 0) {
                $this->numFacturasRecibidas = $countRecibidas;
            }
        }

        $this->calcularImpuestos();
    }

    public function cambiarRegimenWizard(string $nuevoRegimen): void
    {
        $this->regimen = $nuevoRegimen;
        $this->calcularImpuestos();
    }

    public function calcularImpuestos(): void
    {
        if ($this->regimen === 'resico') {
            $this->baseGravable = $this->ingresosTotales;
            $this->isrDeterminado = round($this->baseGravable * 0.015, 2);
            $this->isrAPagar = max(0, round($this->isrDeterminado - $this->retenciones, 2));
        } else {
            $this->baseGravable = max(0, round($this->ingresosTotales - $this->deduccionesTotales, 2));
            $this->isrDeterminado = round($this->baseGravable * 0.30, 2);
            $this->isrAPagar = max(0, round($this->isrDeterminado - $this->retenciones, 2));
        }

        $this->ivaTrasladado = round($this->ingresosTotales * 0.16, 2);
        $this->ivaAcreditable = round($this->deduccionesTotales * 0.16, 2);
        $this->ivaAPagar = max(0, round($this->ivaTrasladado - $this->ivaAcreditable, 2));

        $this->totalAPagar = round($this->isrAPagar + $this->ivaAPagar, 2);
    }

    public function irPaso2(): void
    {
        $this->calcularImpuestos();
        $this->step = 2;
    }

    public function irPaso1(): void
    {
        $this->step = 1;
    }

    public function firmarYEnviarSat(): void
    {
        $this->calcularImpuestos();
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();

        $folioDec = sprintf('DEC-%d%02d-%04d', $this->anio, $this->mes, mt_rand(1000, 9999));

        $declaracion = DeclaracionMensual::create([
            'user_id' => $user->id,
            'folio_declaracion' => $folioDec,
            'mes' => $this->mes,
            'anio' => $this->anio,
            'regimen_fiscal' => $this->regimen,
            'tipo_declaracion' => 'normal',
            'ingresos_totales' => $this->ingresosTotales,
            'deducciones_totales' => $this->deduccionesTotales,
            'retenciones_isr' => $this->retenciones,
            'retenciones_iva' => 0.00,
            'base_gravable_isr' => $this->baseGravable,
            'tasa_isr_aplicada' => ($this->regimen === 'resico') ? 1.50 : 30.00,
            'isr_determinado' => $this->isrDeterminado,
            'isr_a_pagar' => $this->isrAPagar,
            'iva_trasladado' => $this->ivaTrasladado,
            'iva_acreditable' => $this->ivaAcreditable,
            'iva_a_pagar' => $this->ivaAPagar,
            'total_a_pagar' => $this->totalAPagar,
            'estado' => 'presentada',
        ]);

        $declaracion->firmarYPresentar();

        $this->folioRecepcion = $declaracion->folio_recepcion_sat;
        $this->lineaCaptura = $declaracion->linea_captura_sat;
        $this->fechaPresentacion = $declaracion->fecha_presentacion?->format('d/m/Y H:i:s') ?? now()->format('d/m/Y H:i:s');
        $this->fechaLimitePago = $declaracion->fecha_limite_pago?->format('d/m/Y') ?? now()->addDays(17)->format('d/m/Y');
        $this->declaracionGuardadaId = $declaracion->id;

        $this->step = 3;

        Notification::make()
            ->title('¡Declaración Aceptada por el SAT!')
            ->body("Folio Oficial SAT: {$this->folioRecepcion}. Línea de captura generada con éxito.")
            ->icon('heroicon-o-check-badge')
            ->iconColor('success')
            ->success()
            ->send();
    }

    public function reiniciarWizard(): void
    {
        $this->step = 1;
        $this->folioRecepcion = null;
        $this->lineaCaptura = null;
        $this->declaracionGuardadaId = null;
        $this->calcularImpuestos();
    }
}
