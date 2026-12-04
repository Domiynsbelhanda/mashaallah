<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\DocumentActions;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    public function getTitle(): string
    {
        return $this->record->document_label.' '.$this->record->number;
    }

    protected function getHeaderActions(): array
    {
        return [
            DocumentActions::issue(),
            DocumentActions::convert(),
            DocumentActions::addPayment(),
            DocumentActions::sendEmail(),
            DocumentActions::pdf(),
            EditAction::make()->visible(fn () => $this->record->isEditable()),
            ActionGroup::make([
                DocumentActions::attachDgi(),
                DocumentActions::proformaStatus('accepted'),
                DocumentActions::proformaStatus('rejected'),
                DocumentActions::duplicate(),
                DocumentActions::cancel(),
            ])->label('Plus')->button()->color('gray'),
        ];
    }
}
