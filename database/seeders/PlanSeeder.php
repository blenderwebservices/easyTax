<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Personal',
                'slug' => 'personal',
                'max_rfcs' => 1,
                'allows_extra_rfcs' => false,
                'price_annual_mxn' => 1190.00,
                'price_monthly_mxn' => 99.17,
                'target_audience' => 'Contribuyente independiente (RESICO, Sueldos, Actividad Empresarial).',
                'features_json' => [
                    '1 RFC administrado',
                    'Descarga masiva de XMLs y Metadatos del SAT',
                    'Cálculo oficial Art. 106 LISR y RESICO',
                    'Asistente de declaración mensual y bóveda CFDI 4.0',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Emprendedor',
                'slug' => 'emprendedor',
                'max_rfcs' => 5,
                'allows_extra_rfcs' => false,
                'price_annual_mxn' => 2990.00,
                'price_monthly_mxn' => 249.17,
                'target_audience' => 'Dueños de negocio (RFC personal + S.A.S./S.A. de C.V.), familias o contadores iniciando.',
                'features_json' => [
                    'Hasta 5 RFCs administrados',
                    'Bóveda aislada de FIEL y CSD por RFC',
                    'Selector rápido multi-RFC en el panel',
                    'Todas las herramientas de declaración y CFDI 4.0',
                ],
                'is_popular' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Profesional',
                'slug' => 'profesional',
                'max_rfcs' => 10,
                'allows_extra_rfcs' => false,
                'price_annual_mxn' => 4990.00,
                'price_monthly_mxn' => 415.83,
                'target_audience' => 'Contadores independientes o administradores de múltiples razones sociales.',
                'features_json' => [
                    'Hasta 10 RFCs administrados',
                    'Vista técnica compacta por cliente',
                    'Descarga masiva selectiva por RFC y periodo',
                    'Control de deducibilidad e histórico de 6 meses',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Despacho',
                'slug' => 'despacho',
                'max_rfcs' => 25,
                'allows_extra_rfcs' => true,
                'price_annual_mxn' => 8990.00,
                'price_monthly_mxn' => 749.17,
                'target_audience' => 'Despachos contables. Permite comprar paquetes de +5 RFCs adicionales.',
                'features_json' => [
                    'Hasta 25 RFCs base (+ paquetes de 5 RFCs por $1,490 MXN/año)',
                    'Gestión centralizada para equipos contables',
                    'Acuses y representaciones impresas listas para clientes',
                    'Soporte prioritario para cierres mensuales',
                ],
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
