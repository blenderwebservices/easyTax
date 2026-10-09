<?php

namespace App\Filament\Resources\DeclaracionMensuals\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeclaracionMensualForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del Periodo y Contribuyente')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('user_id')
                                ->label('Contribuyente')
                                ->options(User::pluck('name', 'id'))
                                ->default(fn () => User::first()?->id)
                                ->required(),

                            Select::make('mes')
                                ->label('Mes')
                                ->options([
                                    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                                    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                                    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
                                ])
                                ->default(10)
                                ->required(),

                            TextInput::make('anio')
                                ->label('Año')
                                ->numeric()
                                ->default(2026)
                                ->required(),
                        ]),

                        Grid::make(2)->schema([
                            Select::make('regimen_fiscal')
                                ->label('Régimen Fiscal')
                                ->options([
                                    'actividad_empresarial' => 'Actividad Empresarial y Profesional',
                                    'resico' => 'Régimen Simplificado de Confianza (RESICO)',
                                ])
                                ->default('actividad_empresarial')
                                ->required(),

                            Select::make('tipo_declaracion')
                                ->label('Tipo de Declaración')
                                ->options([
                                    'normal' => 'Normal',
                                    'complementaria' => 'Complementaria',
                                ])
                                ->default('normal')
                                ->required(),
                        ]),
                    ]),

                Section::make('Cifras Base del Periodo')
                    ->description('Montos acumulables y deducciones autorizadas.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('ingresos_totales')
                                ->label('Ingresos Cobrados (Base ISR)')
                                ->numeric()
                                ->prefix('$')
                                ->default(150000.00)
                                ->required(),

                            TextInput::make('deducciones_totales')
                                ->label('Deducciones Autorizadas')
                                ->numeric()
                                ->prefix('$')
                                ->default(85000.00)
                                ->required(),

                            TextInput::make('retenciones_isr')
                                ->label('Retenciones de ISR')
                                ->numeric()
                                ->prefix('$')
                                ->default(5000.00)
                                ->required(),
                        ]),
                    ]),

                Section::make('Liquidación de Impuestos')
                    ->description('Cálculo de Impuesto Sobre la Renta (ISR) y Valor Agregado (IVA).')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('base_gravable_isr')
                                ->label('Base Gravable ISR')
                                ->numeric()
                                ->prefix('$')
                                ->default(65000.00),

                            TextInput::make('isr_a_pagar')
                                ->label('ISR a Pagar')
                                ->numeric()
                                ->prefix('$')
                                ->default(14500.00),

                            TextInput::make('iva_a_pagar')
                                ->label('IVA a Pagar')
                                ->numeric()
                                ->prefix('$')
                                ->default(10400.00),

                            TextInput::make('total_a_pagar')
                                ->label('Total a Pagar')
                                ->numeric()
                                ->prefix('$')
                                ->default(24900.00),
                        ]),
                    ]),

                Section::make('Recepción y Estado SAT')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('estado')
                                ->label('Estado de la Declaración')
                                ->options([
                                    'borrador' => 'Borrador',
                                    'calculada' => 'Calculada',
                                    'presentada' => 'Presentada SAT',
                                    'pagada' => 'Pagada',
                                ])
                                ->default('borrador'),

                            TextInput::make('folio_recepcion_sat')
                                ->label('Folio Recepción SAT')
                                ->placeholder('OP-83921048'),

                            TextInput::make('linea_captura_sat')
                                ->label('Línea de Captura')
                                ->placeholder('0226 8923 1184 7291 9302'),
                        ]),

                        Textarea::make('notas')
                            ->label('Notas / Observaciones del Contribuyente')
                            ->rows(2),
                    ]),
            ]);
    }
}
