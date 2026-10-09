<?php

namespace App\Filament\Widgets;

use App\Models\ComprobanteFiscal;
use App\Models\User;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UltimosCfdisWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        $userId = $user?->id;

        return $table
            ->heading('Últimos Comprobantes Fiscales Digitales (CFDI 4.0) Sincronizados')
            ->description('Listado de facturas emitidas y recibidas procesadas automáticamente desde el portal del SAT.')
            ->query(
                fn (): Builder => ComprobanteFiscal::query()
                    ->where('user_id', $userId)
                    ->latest('fecha_emision')
                    ->limit(8)
            )
            ->columns([
                TextColumn::make('tipo')
                    ->label('Tipo CFDI')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ingreso' => 'success',
                        'egreso' => 'danger',
                        'retencion' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'ingreso' => 'Ingreso (Emitida)',
                        'egreso' => 'Gasto (Recibida)',
                        'retencion' => 'Retención',
                        default => ucfirst($state),
                    }),

                TextColumn::make('folio')
                    ->label('Folio')
                    ->formatStateUsing(fn ($record) => ($record->serie ? $record->serie . '-' : '') . $record->folio)
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('emisor_nombre')
                    ->label('Emisor / Proveedor')
                    ->limit(24)
                    ->tooltip(fn ($record) => $record->emisor_nombre),

                TextColumn::make('receptor_nombre')
                    ->label('Receptor / Cliente')
                    ->limit(24)
                    ->tooltip(fn ($record) => $record->receptor_nombre),

                TextColumn::make('fecha_emision')
                    ->label('Fecha')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('concepto_principal')
                    ->label('Concepto')
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->concepto_principal),

                TextColumn::make('metodo_pago')
                    ->label('Pago')
                    ->badge()
                    ->color('info'),

                IconColumn::make('es_deducible')
                    ->label('Deducible')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark'),

                TextColumn::make('total')
                    ->label('Total (MXN)')
                    ->money('MXN')
                    ->weight('bold')
                    ->alignEnd(),
            ])
            ->paginated(false);
    }
}
