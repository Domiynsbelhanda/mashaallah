<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle facture')];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Toutes'),
            'unpaid' => Tab::make('Non payées')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'issued')->where('payment_status', 'unpaid')),
            'partial' => Tab::make('Partielles')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'issued')->where('payment_status', 'partial')),
            'paid' => Tab::make('Payées')->modifyQueryUsing(fn (Builder $query) => $query->where('payment_status', 'paid')),
            'overdue' => Tab::make('En retard')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'issued')->where('payment_status', '!=', 'paid')->whereDate('due_date', '<', now())),
            'draft' => Tab::make('Brouillons')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'draft')),
            'cancelled' => Tab::make('Annulées')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled')),
        ];
    }
}
