<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestInvoices extends TableWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Factures à encaisser';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Invoice::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Invoice::query()->outstanding()->with('company')->orderBy('due_date'))
            ->columns([
                TextColumn::make('number')->label('Facture')->weight('bold')->description(fn (Invoice $r) => $r->company?->name),
                TextColumn::make('balance')->label('Reste')->alignEnd()->state(fn (Invoice $r) => $r->balance)
                    ->formatStateUsing(fn ($state, Invoice $r) => $r->money($state)),
                TextColumn::make('due_date')->label('Échéance')->date('d/m/Y')
                    ->color(fn (Invoice $r) => $r->is_overdue ? 'danger' : null)->visibleFrom('md'),
            ])
            ->recordUrl(fn (Invoice $r) => InvoiceResource::getUrl('view', ['record' => $r]))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Tout est encaissé 👍');
    }
}
