<?php

namespace App\Filament\Resources\ComprobanteFiscals\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ComprobanteFiscalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación del CFDI 4.0')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('user_id')
                                ->label('Contribuyente')
                                ->options(User::pluck('name', 'id'))
                                ->default(fn () => User::first()?->id)
                                ->required(),

                            Select::make('tipo')
                                ->label('Tipo de CFDI')
                                ->options([
                                    'ingreso' => 'Ingreso (Factura Emitida)',
                                    'egreso' => 'Egreso (Gasto Deducible)',
                                    'retencion' => 'Retención de Impuestos',
                                ])
                                ->default('ingreso')
                                ->required(),

                            TextInput::make('uuid')
                                ->label('Folio Fiscal (UUID SAT)')
                                ->default(fn () => (string) Str::uuid())
                                ->required(),
                        ]),

                        Grid::make(4)->schema([
                            TextInput::make('serie')
                                ->label('Serie')
                                ->placeholder('FAC'),

                            TextInput::make('folio')
                                ->label('Folio')
                                ->placeholder('00101')
                                ->required(),

                            DatePicker::make('fecha_emision')
                                ->label('Fecha de Emisión')
                                ->default(now())
                                ->required(),

                            Select::make('metodo_pago')
                                ->label('Método de Pago')
                                ->options([
                                    'PUE' => 'PUE (Pago en una sola exhibición)',
                                    'PPD' => 'PPD (Pago en parcialidades)',
                                ])
                                ->default('PUE')
                                ->required(),
                        ]),
                    ]),

                Section::make('Emisor y Receptor')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('emisor_rfc')
                                ->label('RFC Emisor')
                                ->required(),

                            TextInput::make('emisor_nombre')
                                ->label('Nombre / Razón Social Emisor')
                                ->required(),

                            TextInput::make('receptor_rfc')
                                ->label('RFC Receptor')
                                ->required(),

                            TextInput::make('receptor_nombre')
                                ->label('Nombre / Razón Social Receptor')
                                ->required(),
                        ]),
                    ]),

                Section::make('Concepto y Cifras Fiscales')
                    ->schema([
                        TextInput::make('concepto_principal')
                            ->label('Concepto / Descripción del Bien o Servicio')
                            ->required(),

                        Grid::make(4)->schema([
                            TextInput::make('subtotal')
                                ->label('Subtotal')
                                ->numeric()
                                ->prefix('$')
                                ->required(),

                            TextInput::make('iva_trasladado')
                                ->label('IVA 16%')
                                ->numeric()
                                ->prefix('$')
                                ->default(0),

                            TextInput::make('isr_retenido')
                                ->label('Retención ISR')
                                ->numeric()
                                ->prefix('$')
                                ->default(0),

                            TextInput::make('total')
                                ->label('Total')
                                ->numeric()
                                ->prefix('$')
                                ->required(),
                        ]),

                        Grid::make(3)->schema([
                            Toggle::make('es_deducible')
                                ->label('¿Es gasto deducible de impuestos?')
                                ->default(true),

                            Select::make('estado_sat')
                                ->label('Estado en el SAT')
                                ->options([
                                    'vigente' => 'Vigente',
                                    'cancelado' => 'Cancelado',
                                ])
                                ->default('vigente'),

                            Select::make('uso_cfdi')
                                ->label('Uso del CFDI')
                                ->options([
                                    'G03' => 'G03 - Gastos en general',
                                    'G01' => 'G01 - Adquisición de mercancías',
                                    'P01' => 'P01 - Por definir',
                                    'CP01' => 'CP01 - Pagos',
                                ])
                                ->default('G03'),
                        ]),
                    ]),
            ]);
    }
}
