<?php

namespace App\Filament\Resources\ComprobanteFiscals\Tables;

use App\Models\ComprobanteFiscal;
use App\Services\SatStatusService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Throwable;

class ComprobanteFiscalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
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
                        'ingreso' => 'Emitida',
                        'egreso' => 'Recibida',
                        'retencion' => 'Retención',
                        default => ucfirst($state),
                    }),

                TextColumn::make('tipo_comprobante_sat')
                    ->label('Efecto SAT')
                    ->badge()
                    ->color(fn (ComprobanteFiscal $record): string => $record->tipo_sat_color)
                    ->formatStateUsing(fn (ComprobanteFiscal $record): string => $record->tipo_sat_label),

                TextColumn::make('complemento')
                    ->label('Complemento')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (ComprobanteFiscal $record): ?string => $record->complemento_label)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('folio')
                    ->label('Serie / Folio')
                    ->formatStateUsing(fn (ComprobanteFiscal $record) => ($record->serie ? $record->serie.'-' : '').$record->folio)
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->searchable(),

                TextColumn::make('emisor_nombre')
                    ->label('Emisor')
                    ->limit(22)
                    ->tooltip(fn ($record) => $record->emisor_rfc.' - '.$record->emisor_nombre)
                    ->searchable(),

                TextColumn::make('receptor_nombre')
                    ->label('Receptor')
                    ->limit(22)
                    ->tooltip(fn ($record) => $record->receptor_rfc.' - '.$record->receptor_nombre)
                    ->searchable(),

                TextColumn::make('fecha_emision')
                    ->label('Emisión')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('concepto_principal')
                    ->label('Concepto')
                    ->limit(28)
                    ->tooltip(fn ($record) => $record->concepto_principal)
                    ->searchable(),

                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->money('MXN')
                    ->alignEnd()
                    ->toggleable(),

                TextColumn::make('iva_trasladado')
                    ->label('IVA 16%')
                    ->money('MXN')
                    ->alignEnd()
                    ->toggleable(),

                TextColumn::make('isr_retenido')
                    ->label('Retención ISR')
                    ->money('MXN')
                    ->alignEnd()
                    ->color('danger')
                    ->toggleable(),

                TextColumn::make('total')
                    ->label('Total CFDI')
                    ->money('MXN')
                    ->weight('bold')
                    ->alignEnd()
                    ->sortable(),

                TextColumn::make('metodo_pago')
                    ->label('Método')
                    ->badge()
                    ->color('info'),

                IconColumn::make('es_deducible')
                    ->label('Deducible')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark'),

                TextColumn::make('estado_sat')
                    ->label('SAT')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'vigente' ? 'success' : 'danger')
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->defaultSort('fecha_emision', 'desc')
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Dirección')
                    ->options([
                        'ingreso' => 'Emitidas (Ingresos)',
                        'egreso' => 'Recibidas (Gastos)',
                        'retencion' => 'Retención de Impuestos',
                    ]),
                SelectFilter::make('tipo_comprobante_sat')
                    ->label('Tipo CFDI SAT')
                    ->options([
                        'I' => 'Factura (I)',
                        'E' => 'Nota de Crédito (E)',
                        'P' => 'Complemento de Pago (P)',
                        'N' => 'Nómina (N)',
                        'T' => 'Traslado / Carta Porte (T)',
                    ]),
                SelectFilter::make('complemento')
                    ->label('Complemento')
                    ->options([
                        'pagos' => 'Pagos 2.0 (REP)',
                        'nomina' => 'Nómina 1.2',
                        'cartaporte' => 'Carta Porte',
                    ]),
                SelectFilter::make('estado_sat')
                    ->label('Estado SAT')
                    ->options([
                        'vigente' => 'Vigente',
                        'cancelado' => 'Cancelado',
                    ]),
                SelectFilter::make('metodo_pago')
                    ->label('Método de Pago')
                    ->options([
                        'PUE' => 'PUE (Pago en una sola exhibición)',
                        'PPD' => 'PPD (Pago en parcialidades)',
                    ]),
                TernaryFilter::make('es_deducible')
                    ->label('¿Es Deducible?'),
            ])
            ->recordActions([
                Action::make('verificar_estatus_sat')
                    ->label('Estatus SAT')
                    ->icon('heroicon-o-shield-check')
                    ->color('warning')
                    ->tooltip('Consultar vigencia real en el WebService público del SAT')
                    ->action(function (ComprobanteFiscal $record, SatStatusService $satStatus): void {
                        try {
                            $result = $satStatus->checkAndUpdate($record);
                            Notification::make()
                                ->title("Estatus SAT: {$result['estado']}")
                                ->body("UUID: {$record->uuid}. {$result['es_cancelable']}")
                                ->color(strtolower($result['estado']) === 'cancelado' ? 'danger' : 'success')
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Error al consultar SAT')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('ver_pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->tooltip('Ver o Imprimir Representación Impresa CFDI 4.0')
                    ->url(fn (ComprobanteFiscal $record) => route('cfdi.pdf', ['id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('descargar_xml')
                    ->label('XML')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->tooltip('Descargar XML del SAT con Timbre Fiscal Digital')
                    ->url(fn (ComprobanteFiscal $record) => route('cfdi.xml', ['id' => $record->id]))
                    ->openUrlInNewTab(),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
