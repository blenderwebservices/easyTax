<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\Invoice;
use App\Services\Invoicing\ManualInvoicingProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-dollar';

    protected static ?string $navigationLabel = 'Facturas por Emitir (Admin)';

    protected static ?string $modelLabel = 'Factura CFDI 4.0';

    protected static ?string $pluralModelLabel = 'Facturas CFDI 4.0';

    protected static string|UnitEnum|null $navigationGroup = 'Documentos';

    protected static ?int $navigationSort = 30;

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->is_admin;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('rfc_snapshot')->label('RFC')->fontFamily('mono')->searchable(),
                TextColumn::make('legal_name_snapshot')->label('Razón Social')->limit(24)->searchable(),
                TextColumn::make('tax_regime_snapshot')->label('Régimen'),
                TextColumn::make('cfdi_use_snapshot')->label('Uso CFDI'),
                TextColumn::make('total_mxn')->label('Total')->money('MXN'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'issued' => 'success',
                        'pending_issue' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('sat_uuid')->label('UUID SAT')->fontFamily('mono')->limit(16),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending_issue' => 'Pendiente de emisión',
                        'issued' => 'Emitida',
                        'error' => 'Error',
                    ]),
            ])
            ->recordActions([
                Action::make('cargar_cfdi')
                    ->label('Cargar XML y PDF')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (Invoice $record): bool => $record->status === Invoice::STATUS_PENDING_ISSUE)
                    ->form([
                        TextInput::make('sat_uuid')->label('UUID del SAT')->required()->maxLength(36),
                        TextInput::make('series')->label('Serie (opcional)')->maxLength(20),
                        TextInput::make('folio')->label('Folio (opcional)')->maxLength(20),
                        FileUpload::make('xml_file')
                            ->label('Archivo XML timbrado')
                            ->disk('local')
                            ->directory('tmp-admin-invoices')
                            ->required(),
                        FileUpload::make('pdf_file')
                            ->label('Archivo PDF timbrado')
                            ->disk('local')
                            ->directory('tmp-admin-invoices')
                            ->required(),
                    ])
                    ->action(function (Invoice $record, array $data, ManualInvoicingProvider $provider): void {
                        $xmlContents = $data['xml_file'] instanceof TemporaryUploadedFile
                            ? (string) $data['xml_file']->get()
                            : (string) Storage::disk('local')->get($data['xml_file']);
                        $pdfContents = $data['pdf_file'] instanceof TemporaryUploadedFile
                            ? (string) $data['pdf_file']->get()
                            : (string) Storage::disk('local')->get($data['pdf_file']);

                        $provider->issue($record, [
                            'sat_uuid' => $data['sat_uuid'],
                            'series' => $data['series'] ?? null,
                            'folio' => $data['folio'] ?? null,
                            'xml_contents' => $xmlContents,
                            'pdf_contents' => $pdfContents,
                        ]);

                        Notification::make()
                            ->title('Factura Emitida y Enviada')
                            ->body("La factura #{$record->id} se marcó como emitida y se envió a {$record->billing_email_snapshot}.")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
        ];
    }
}
