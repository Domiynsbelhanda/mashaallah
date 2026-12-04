<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Payment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Paiements';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['invoice', 'user']))
            ->columns([
                TextColumn::make('paid_at')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('invoice.number')->label('Facture')->weight('bold')
                    ->url(fn (Payment $r) => InvoiceResource::getUrl('view', ['record' => $r->invoice_id])),
                TextColumn::make('amount')->label('Montant')->alignEnd()->weight('bold')
                    ->formatStateUsing(fn ($state, Payment $r) => $r->invoice?->money($state)),
                TextColumn::make('method')->label('Mode')->badge()->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? $state),
                TextColumn::make('reference')->label('Référence')->placeholder('—')->visibleFrom('md'),
            ])
            ->defaultSort('paid_at', 'desc');
    }
}
