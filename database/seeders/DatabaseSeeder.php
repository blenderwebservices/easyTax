<?php

namespace Database\Seeders;

use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\SincronizacionSat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        // 1. Crear el usuario Juan Pérez (del landing de DeclaraFácil)
        $user = User::updateOrCreate(
            ['email' => 'juan.perez@easytax.mx'],
            [
                'name' => 'Juan Pérez',
                'password' => Hash::make('password'),
                'rfc' => 'PEAJ890521XXX',
                'razon_social' => 'JUAN PEREZ ASOCIADOS',
                'regimen_fiscal' => 'actividad_empresarial',
                'curp' => 'PEAJ890521HDFRRN09',
                'codigo_postal' => '06600',
                'sat_sync_connected' => true,
                'sat_last_synced_at' => now()->subMinutes(15),
                'fiel_configurada' => true,
                'fiel_vigencia' => now()->addYears(2),
                'fiel_password' => 'ClaveFiel2026*',
                'csd_configurado' => true,
                'csd_numero_serie' => '30001000000500003412',
                'csd_vigencia' => now()->addYears(3),
                'csd_password' => 'ClaveCsd2026*',
            ]
        );

        // Crear otro usuario para pruebas con RESICO
        User::updateOrCreate(
            ['email' => 'maria.lopez@easytax.mx'],
            [
                'name' => 'María López Contable',
                'password' => Hash::make('password'),
                'rfc' => 'LOPM920314YY1',
                'razon_social' => 'MARIA LOPEZ SERVICIOS TI',
                'regimen_fiscal' => 'resico',
                'curp' => 'LOPM920314MDFRRN02',
                'codigo_postal' => '03100',
                'sat_sync_connected' => true,
                'sat_last_synced_at' => now()->subHours(2),
            ]
        );

        // Limpiar registros previos del usuario para idempontencia
        $user->comprobantesFiscales()->delete();
        $user->declaracionesMensuales()->delete();
        $user->sincronizacionesSat()->delete();

        // 2. Crear CFDIs de Ingreso (42 facturas que totalizan ~$150,000 en Octubre 2026)
        $clientes = [
            ['rfc' => 'BBV931201991', 'nombre' => 'BBVA MEXICO SA'],
            ['rfc' => 'AME980512KL9', 'nombre' => 'AMAZON MEXICO SERVICIOS S DE RL'],
            ['rfc' => 'GPO100315P99', 'nombre' => 'GRUPO BIMBO SAB DE CV'],
            ['rfc' => 'WAL8602111N2', 'nombre' => 'NUEVA WALMART DE MEXICO S DE RL'],
            ['rfc' => 'FEM950821M89', 'nombre' => 'FOMENTO ECONOMICO MEXICANO SAB'],
            ['rfc' => 'TEL940601QW1', 'nombre' => 'TELEFONOS DE MEXICO SAB DE CV'],
            ['rfc' => 'SOL150420RT8', 'nombre' => 'SOLUCIONES DIGITALES INTEGRADAS SA'],
        ];

        $conceptosIngreso = [
            'Servicios de consultoría estratégica fiscal',
            'Desarrollo de plataforma cloud mensual',
            'Auditoría y revisión de sistemas contables',
            'Honorarios profesionales desarrollo de software',
            'Asesoría técnica y soporte continuo',
            'Capacitación corporativa especializada',
        ];

        // 42 facturas de ingreso distribuidas
        $sumaIngresos = 0;
        for ($i = 1; $i <= 42; $i++) {
            $cliente = $clientes[($i - 1) % count($clientes)];
            $concepto = $conceptosIngreso[($i - 1) % count($conceptosIngreso)];

            // Subtotales variables para sumar aprox 150,000
            $subtotal = round(3200 + (sin($i) * 1200) + (($i % 5) * 450), 2);
            $sumaIngresos += $subtotal;
            $iva = round($subtotal * 0.16, 2);
            // Algunas facturas con retención institucional del 10% de ISR
            $isrRetenido = ($i % 4 === 0) ? round($subtotal * 0.10, 2) : 0;
            $ivaRetenido = ($i % 4 === 0) ? round($subtotal * 0.106667, 2) : 0;
            $total = $subtotal + $iva - $isrRetenido - $ivaRetenido;

            ComprobanteFiscal::create([
                'user_id' => $user->id,
                'uuid' => (string) Str::uuid(),
                'tipo' => 'ingreso',
                'serie' => 'FAC',
                'folio' => str_pad((string) (100 + $i), 5, '0', STR_PAD_LEFT),
                'emisor_rfc' => $user->rfc,
                'emisor_nombre' => $user->razon_social,
                'receptor_rfc' => $cliente['rfc'],
                'receptor_nombre' => $cliente['nombre'],
                'fecha_emision' => now()->startOfMonth()->addDays(min(27, $i % 28)),
                'metodo_pago' => 'PUE',
                'forma_pago' => ($i % 2 === 0) ? '03' : '04',
                'uso_cfdi' => 'G03',
                'subtotal' => $subtotal,
                'descuento' => 0,
                'iva_trasladado' => $iva,
                'iva_retenido' => $ivaRetenido,
                'isr_retenido' => $isrRetenido,
                'total' => $total,
                'concepto_principal' => $concepto,
                'es_deducible' => false, // Es ingreso, no deducción
                'mes' => 10,
                'anio' => 2026,
                'estado_sat' => 'vigente',
            ]);
        }

        // 3. Crear CFDIs de Egreso (18 facturas deducibles que totalizan ~$85,000 en Octubre 2026)
        $proveedores = [
            ['rfc' => 'CFE370814QI0', 'nombre' => 'COMISION FEDERAL DE ELECTRICIDAD', 'concepto' => 'Suministro de energía eléctrica oficina'],
            ['rfc' => 'TME840315KT6', 'nombre' => 'TELMEX TELECOMUNICACIONES', 'concepto' => 'Servicio empresarial de internet y telefonía'],
            ['rfc' => 'WWK170301KL8', 'nombre' => 'WEWORK MEXICO OPERADORA', 'concepto' => 'Arrendamiento de oficinas y coworking'],
            ['rfc' => 'APL120405US9', 'nombre' => 'APPLE OPERATIONS MEXICO S DE RL', 'concepto' => 'Equipo de cómputo para desarrollo'],
            ['rfc' => 'GMS110901AB3', 'nombre' => 'GOOGLE CLOUD MEXICO S DE RL', 'concepto' => 'Infraestructura cloud y servidores'],
            ['rfc' => 'OFF950101XYZ', 'nombre' => 'OFFICE DEPOT DE MEXICO SA', 'concepto' => 'Papelería y consumibles de oficina'],
            ['rfc' => 'PEM010101PEM', 'nombre' => 'PETROMAX SERVICIOS SA DE CV', 'concepto' => 'Combustible para transporte de trabajo'],
            ['rfc' => 'AWS140510US1', 'nombre' => 'AMAZON WEB SERVICES MEXICO', 'concepto' => 'Alojamiento de bases de datos'],
        ];

        for ($j = 1; $j <= 18; $j++) {
            $prov = $proveedores[($j - 1) % count($proveedores)];
            // Subtotales variables para aproximar $85,000
            $subtotal = round(4200 + ($j * 350) + (cos($j) * 800), 2);
            $iva = round($subtotal * 0.16, 2);
            $total = $subtotal + $iva;

            ComprobanteFiscal::create([
                'user_id' => $user->id,
                'uuid' => (string) Str::uuid(),
                'tipo' => 'egreso',
                'serie' => 'GTO',
                'folio' => str_pad((string) (500 + $j), 5, '0', STR_PAD_LEFT),
                'emisor_rfc' => $prov['rfc'],
                'emisor_nombre' => $prov['nombre'],
                'receptor_rfc' => $user->rfc,
                'receptor_nombre' => $user->razon_social,
                'fecha_emision' => now()->startOfMonth()->addDays(min(27, ($j * 2) % 28)),
                'metodo_pago' => 'PUE',
                'forma_pago' => '03',
                'uso_cfdi' => 'G03',
                'subtotal' => $subtotal,
                'descuento' => 0,
                'iva_trasladado' => $iva,
                'iva_retenido' => 0,
                'isr_retenido' => 0,
                'total' => $total,
                'concepto_principal' => $prov['concepto'],
                'es_deducible' => true,
                'mes' => 10,
                'anio' => 2026,
                'estado_sat' => 'vigente',
            ]);
        }

        // 4. Crear Declaración del mes actual (Octubre 2026 - Borrador interactivo con las cifras del landing)
        $declaraOctubre = DeclaracionMensual::create([
            'user_id' => $user->id,
            'folio_declaracion' => 'DEC-202610-0042',
            'mes' => 10,
            'anio' => 2026,
            'regimen_fiscal' => 'actividad_empresarial',
            'tipo_declaracion' => 'normal',
            'ingresos_totales' => 150000.00,
            'deducciones_totales' => 85000.00,
            'retenciones_isr' => 5000.00,
            'retenciones_iva' => 0.00,
            'estado' => 'borrador',
        ]);
        $declaraOctubre->calcular();
        $declaraOctubre->save();

        // 5. Crear Declaraciones de meses anteriores ya presentadas y pagadas
        $mesesAnteriores = [
            ['mes' => 8, 'anio' => 2026, 'ingresos' => 135000.00, 'deducciones' => 78000.00, 'retenciones' => 4500.00, 'estado' => 'pagada'],
            ['mes' => 9, 'anio' => 2026, 'ingresos' => 142000.00, 'deducciones' => 81000.00, 'retenciones' => 4800.00, 'estado' => 'presentada'],
        ];

        foreach ($mesesAnteriores as $item) {
            $dec = DeclaracionMensual::create([
                'user_id' => $user->id,
                'folio_declaracion' => sprintf('DEC-%d%02d-%04d', $item['anio'], $item['mes'], mt_rand(10, 99)),
                'mes' => $item['mes'],
                'anio' => $item['anio'],
                'regimen_fiscal' => 'actividad_empresarial',
                'tipo_declaracion' => 'normal',
                'ingresos_totales' => $item['ingresos'],
                'deducciones_totales' => $item['deducciones'],
                'retenciones_isr' => $item['retenciones'],
                'retenciones_iva' => 0.00,
                'estado' => $item['estado'],
            ]);
            $dec->firmarYPresentar();
            if ($item['estado'] === 'pagada') {
                $dec->estado = 'pagada';
                $dec->save();
            }
        }

        // 6. Registro de sincronización con el SAT
        SincronizacionSat::create([
            'user_id' => $user->id,
            'fecha_sincronizacion' => now()->subMinutes(15),
            'facturas_ingreso_descargadas' => 42,
            'facturas_egreso_descargadas' => 18,
            'estado' => 'completada',
            'mensaje' => 'Sincronización exitosa. Se descargaron 42 facturas emitidas y 18 facturas recibidas.',
        ]);
    }
}
