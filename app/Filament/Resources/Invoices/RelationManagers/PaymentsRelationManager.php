<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\Invoice;
use App\Models\Payment;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Paiements';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->payments()->count() ?: null;
    }

    public function table(Table $table): Table
    {
        /** @var Invoice $invoice */
        $invoice = $this->getOwnerRecord();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('paid_at')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('amount')->label('Montant')->alignEnd()->weight('bold')->formatStateUsing(fn ($state) => $invoice->money($state)),
                TextColumn::make('method')->label('Mode')->badge()->formatStateUsing(fn ($state) => Payment::METHODS[$state] ?? $state),
                TextColumn::make('reference')->label('Référence')->placeholder('—')->visibleFrom('md'),
                TextColumn::make('user.name')->label('Saisi par')->visibleFrom('lg'),
            ])
            ->recordActions([
                DeleteAction::make()->visible(fn () => auth()->user()?->can('update', $invoice))
                    ->after(fn () => $this->dispatch('$refresh')),
            ])
            ->emptyStateHeading('Aucun paiement')
            ->emptyStateDescription('Utilisez « Enregistrer un paiement » en haut de la page.');
    }
}
