<?php

namespace App\Filament\Resources\DeclaracionMensuals\Tables;

use App\Models\DeclaracionMensual;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DeclaracionMensualsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio_declaracion')
                    ->label('Folio')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->fontFamily('mono'),

                TextColumn::make('nombre_periodo')
                    ->label('Periodo')
                    ->badge()
                    ->color('gray')
                    ->sortable(['anio', 'mes']),

                TextColumn::make('regimen_fiscal')
                    ->label('Régimen')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'resico' ? 'info' : 'primary')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'resico' => 'RESICO',
                        'actividad_empresarial' => 'Act. Empresarial',
                        default => ucfirst($state),
                    }),

                TextColumn::make('ingresos_totales')
                    ->label('Ingresos Cobrados')
                    ->money('MXN')
                    ->alignEnd(),

                TextColumn::make('deducciones_totales')
                    ->label('Deducciones')
                    ->money('MXN')
                    ->alignEnd(),

                TextColumn::make('isr_a_pagar')
                    ->label('ISR')
                    ->money('MXN')
                    ->alignEnd(),

                TextColumn::make('iva_a_pagar')
                    ->label('IVA')
                    ->money('MXN')
                    ->alignEnd(),

                TextColumn::make('total_a_pagar')
                    ->label('Total a Pagar')
                    ->money('MXN')
                    ->weight('bold')
                    ->color('success')
                    ->alignEnd(),

                TextColumn::make('estado')
                    ->label('Estado SAT')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'borrador' => 'warning',
                        'calculada' => 'info',
                        'presentada' => 'success',
                        'pagada' => 'emerald',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'borrador' => 'Borrador',
                        'calculada' => 'Calculada',
                        'presentada' => 'Presentada SAT',
                        'pagada' => 'Pagada en Banco',
                        default => ucfirst($state),
                    }),

                TextColumn::make('folio_recepcion_sat')
                    ->label('Folio SAT')
                    ->fontFamily('mono')
                    ->placeholder('Pendiente')
                    ->searchable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'calculada' => 'Calculada',
                        'presentada' => 'Presentada SAT',
                        'pagada' => 'Pagada',
                    ]),
                SelectFilter::make('regimen_fiscal')
                    ->label('Régimen Fiscal')
                    ->options([
                        'actividad_empresarial' => 'Actividad Empresarial y Profesional',
                        'resico' => 'Régimen Simplificado (RESICO)',
                    ]),
            ])
            ->recordActions([
                Action::make('recalcular')
                    ->label('Recalcular')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->visible(fn (DeclaracionMensual $record) => in_array($record->estado, ['borrador', 'calculada']))
                    ->action(function (DeclaracionMensual $record) {
                        $record->calcular();
                        $record->save();
                        Notification::make()
                            ->title('Impuestos Recalculados')
                            ->body('Se han actualizado los cálculos de ISR e IVA.')
                            ->success()
                            ->send();
                    }),

                Action::make('presentar_sat')
                    ->label('Presentar SAT')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirmar Firma Electrónica y Presentación SAT')
                    ->modalDescription('¿Deseas firmar digitalmente esta declaración mensual con tu e.Firma y enviarla al SAT?')
                    ->modalSubmitActionLabel('Firmar y Presentar')
                    ->visible(fn (DeclaracionMensual $record) => in_array($record->estado, ['borrador', 'calculada']))
                    ->action(function (DeclaracionMensual $record) {
                        $record->firmarYPresentar();
                        Notification::make()
                            ->title('Declaración Aceptada por el SAT')
                            ->body("Folio: {$record->folio_recepcion_sat}. Línea de captura generada.")
                            ->success()
                            ->send();
                    }),

                Action::make('ver_acuse')
                    ->label('Acuse SAT')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (DeclaracionMensual $record) => route('acuse.sat', ['id' => $record->id]))
                    ->openUrlInNewTab()
                    ->visible(fn (DeclaracionMensual $record) => in_array($record->estado, ['presentada', 'pagada'])),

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
