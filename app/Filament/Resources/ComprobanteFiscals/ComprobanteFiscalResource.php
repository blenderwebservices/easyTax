<?php

namespace App\Filament\Resources\ComprobanteFiscals;

use App\Filament\Resources\ComprobanteFiscals\Pages\CreateComprobanteFiscal;
use App\Filament\Resources\ComprobanteFiscals\Pages\EditComprobanteFiscal;
use App\Filament\Resources\ComprobanteFiscals\Pages\ListComprobanteFiscals;
use App\Filament\Resources\ComprobanteFiscals\Pages\ViewComprobanteFiscal;
use App\Filament\Resources\ComprobanteFiscals\Schemas\ComprobanteFiscalForm;
use App\Filament\Resources\ComprobanteFiscals\Schemas\ComprobanteFiscalInfolist;
use App\Filament\Resources\ComprobanteFiscals\Tables\ComprobanteFiscalsTable;
use App\Models\ComprobanteFiscal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class ComprobanteFiscalResource extends Resource
{
    protected static ?string $model = ComprobanteFiscal::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Facturas y CFDI 4.0';

    protected static ?string $modelLabel = 'Comprobante Fiscal (CFDI)';

    protected static ?string $pluralModelLabel = 'Facturas y CFDI 4.0';

    protected static string | UnitEnum | null $navigationGroup = 'Gestión Fiscal';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'folio';

    public static function form(Schema $schema): Schema
    {
        return ComprobanteFiscalForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ComprobanteFiscalInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComprobanteFiscalsTable::configure($table);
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
            'index' => ListComprobanteFiscals::route('/'),
            'create' => CreateComprobanteFiscal::route('/create'),
            'view' => ViewComprobanteFiscal::route('/{record}'),
            'edit' => EditComprobanteFiscal::route('/{record}/edit'),
        ];
    }
}
