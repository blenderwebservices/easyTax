<?php

namespace App\Filament\Resources\DeclaracionMensuals;

use App\Filament\Resources\DeclaracionMensuals\Pages\CreateDeclaracionMensual;
use App\Filament\Resources\DeclaracionMensuals\Pages\EditDeclaracionMensual;
use App\Filament\Resources\DeclaracionMensuals\Pages\ListDeclaracionMensuals;
use App\Filament\Resources\DeclaracionMensuals\Pages\ViewDeclaracionMensual;
use App\Filament\Resources\DeclaracionMensuals\Schemas\DeclaracionMensualForm;
use App\Filament\Resources\DeclaracionMensuals\Schemas\DeclaracionMensualInfolist;
use App\Filament\Resources\DeclaracionMensuals\Tables\DeclaracionMensualsTable;
use App\Models\DeclaracionMensual;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class DeclaracionMensualResource extends Resource
{
    protected static ?string $model = DeclaracionMensual::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Historial de Declaraciones';

    protected static ?string $modelLabel = 'Declaración Fiscal';

    protected static ?string $pluralModelLabel = 'Declaraciones Fiscales';

    protected static string | UnitEnum | null $navigationGroup = 'Gestión Fiscal';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'folio_declaracion';

    public static function form(Schema $schema): Schema
    {
        return DeclaracionMensualForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DeclaracionMensualInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeclaracionMensualsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeclaracionMensuals::route('/'),
            'create' => CreateDeclaracionMensual::route('/create'),
            'view' => ViewDeclaracionMensual::route('/{record}'),
            'edit' => EditDeclaracionMensual::route('/{record}/edit'),
        ];
    }
}
