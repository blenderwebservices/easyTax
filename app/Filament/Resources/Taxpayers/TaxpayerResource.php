<?php

namespace App\Filament\Resources\Taxpayers;

use App\Filament\Resources\Taxpayers\Pages\CreateTaxpayer;
use App\Filament\Resources\Taxpayers\Pages\EditTaxpayer;
use App\Filament\Resources\Taxpayers\Pages\ListTaxpayers;
use App\Models\Taxpayer;
use App\Services\SatCatalogsService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class TaxpayerResource extends Resource
{
    protected static ?string $model = Taxpayer::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Mis RFCs / Clientes';

    protected static ?string $modelLabel = 'RFC Contribuyente';

    protected static ?string $pluralModelLabel = 'RFCs / Contribuyentes';

    protected static string|UnitEnum|null $navigationGroup = 'Configuración SAT';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('owner_user_id', Auth::id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('rfc')
                ->label('RFC')
                ->required()
                ->minLength(12)
                ->maxLength(13)
                ->rule(static function (): \Closure {
                    return function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! app(SatCatalogsService::class)->isValidRfcFormat((string) $value)) {
                            $fail('El RFC no cumple con el formato oficial del SAT.');
                        }
                    };
                })
                ->dehydrateStateUsing(fn (string $state): string => strtoupper(trim($state))),

            TextInput::make('razon_social')
                ->label('Nombre o Razón Social')
                ->required()
                ->dehydrateStateUsing(fn (string $state): string => strtoupper(trim($state))),

            Select::make('regimen_fiscal')
                ->label('Régimen Fiscal')
                ->options([
                    'actividad_empresarial' => '612 - Actividad Empresarial y Profesional',
                    'resico' => '626 - RESICO',
                    'arrendamiento' => '606 - Arrendamiento',
                    'sueldos' => '605 - Sueldos y Salarios',
                    'general_pm' => '601 - General de Ley Personas Morales',
                ])
                ->default('actividad_empresarial')
                ->required(),

            TextInput::make('codigo_postal')
                ->label('Código Postal Fiscal')
                ->maxLength(5),

            Toggle::make('is_active')
                ->label('RFC Activo')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rfc')
                    ->label('RFC')
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('razon_social')
                    ->label('Razón Social')
                    ->searchable(),
                TextColumn::make('regimen_fiscal')
                    ->label('Régimen')
                    ->badge(),
                IconColumn::make('fiel_configurada')
                    ->label('FIEL')
                    ->boolean(),
                IconColumn::make('csd_configurado')
                    ->label('CSD')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTaxpayers::route('/'),
            'create' => CreateTaxpayer::route('/create'),
            'edit' => EditTaxpayer::route('/{record}/edit'),
        ];
    }
}
