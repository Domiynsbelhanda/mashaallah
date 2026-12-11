<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Proformas\ProformaResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompany extends ViewRecord
{
    protected static string $resource = CompanyResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    protected function getHeaderActions(): array
    {
        $canCreate = fn () => auth()->user()?->can('create', Invoice::class);

        return [
            Action::make('newInvoice')->label('Nouvelle facture')->icon('heroicon-o-document-plus')
                ->visible($canCreate)
                ->url(fn () => InvoiceResource::getUrl('create', ['company_id' => $this->record->getKey()])),
            Action::make('newProforma')->label('Nouvelle proforma')->icon('heroicon-o-document-duplicate')->color('gray')
                ->visible($canCreate)
                ->url(fn () => ProformaResource::getUrl('create', ['company_id' => $this->record->getKey()])),
            \App\Filament\Resources\Companies\StatementActions::generate(),
            EditAction::make()->label('Modifier le profil')->color('gray'),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Profil';
    }
}
