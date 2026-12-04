<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Invoices\DocumentActions;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Factures';

    /** @var class-string<InvoiceResource> */
    protected static string $documentResource = InvoiceResource::class;

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->{static::$relationship}()->count() ?: null;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        $resource = static::$documentResource;
        $proforma = $resource::isProformaResource();

        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->label('Numéro')->searchable()->weight('bold')
                    ->description(fn (Invoice $r) => $r->object),
                TextColumn::make('issue_date')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('total')->label('Total')->alignEnd()->weight('bold')->formatStateUsing(fn ($state, Invoice $r) => $r->money($state))
                    ->description(fn (Invoice $r) => ! $proforma && $r->status === 'issued' && $r->balance > 0 ? 'Reste '.$r->money($r->balance) : null),
                TextColumn::make('status')->label('Statut')->badge()->formatStateUsing(fn (Invoice $r) => $r->status_label)
                    ->color(fn (Invoice $r) => $resource::statusColor($r)),
                TextColumn::make('payment_status')->label('Paiement')->badge()->hidden($proforma)
                    ->formatStateUsing(fn ($state, Invoice $r) => $r->is_overdue ? 'En retard' : Invoice::PAYMENT_STATUSES[$state])
                    ->color(fn ($state, Invoice $r) => $r->is_overdue ? 'danger' : $resource::paymentColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options($proforma ? Invoice::PROFORMA_STATUSES : Invoice::INVOICE_STATUSES),
                SelectFilter::make('payment_status')->label('Paiement')->options(Invoice::PAYMENT_STATUSES)->hidden($proforma),
            ])
            ->headerActions([
                Action::make('create')
                    ->label($proforma ? 'Nouvelle proforma' : 'Nouvelle facture')
                    ->icon('heroicon-o-plus')
                    ->visible(fn () => auth()->user()?->can('create', Invoice::class))
                    ->url(fn () => $resource::getUrl('create', ['company_id' => $this->getOwnerRecord()->getKey()])),
            ])
            ->recordUrl(fn (Invoice $r) => $resource::getUrl('view', ['record' => $r]))
            ->recordActions([
                ActionGroup::make([
                    Action::make('open')->label('Ouvrir')->icon('heroicon-o-eye')->url(fn (Invoice $r) => $resource::getUrl('view', ['record' => $r])),
                    DocumentActions::pdf(),
                    DocumentActions::sendEmail(),
                    DocumentActions::addPayment(),
                ]),
            ])
            ->defaultSort('issue_date', 'desc');
    }
}
