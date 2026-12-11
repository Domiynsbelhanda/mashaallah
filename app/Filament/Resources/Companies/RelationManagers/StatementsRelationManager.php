<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Companies\StatementActions;
use App\Models\Statement;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StatementsRelationManager extends RelationManager
{
    protected static string $relationship = 'statements';

    protected static ?string $title = 'Relevés impayés';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->statements()->count() ?: null;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->modifyQueryUsing(fn ($query) => $query->with(['department', 'user'])->withCount('emailLogs'))
            ->columns([
                TextColumn::make('number')->label('Relevé')->weight('bold')->sortable()
                    ->formatStateUsing(fn ($state) => 'N°'.str_pad((string) $state, 3, '0', STR_PAD_LEFT))
                    ->description(fn (Statement $r) => $r->department?->name),
                TextColumn::make('statement_date')->label('Date')->date('d/m/Y')->sortable(),
                TextColumn::make('lines')->label('Factures')->badge()->alignCenter()
                    ->state(fn (Statement $r) => count($r->lines)),
                TextColumn::make('total')->label('Total dû')->alignEnd()->weight('bold')
                    ->formatStateUsing(fn ($state, Statement $r) => $r->money($state))
                    ->description(fn (Statement $r) => (float) $r->total_advances > 0 ? 'dont avances '.$r->money($r->total_advances) : null),
                TextColumn::make('email_logs_count')->label('Envois')->badge()->color('info')->alignCenter()->visibleFrom('md'),
                TextColumn::make('user.name')->label('Par')->visibleFrom('lg'),
            ])
            ->headerActions([StatementActions::generate()])
            ->recordUrl(fn (Statement $r) => route('documents.statement', $r), shouldOpenInNewTab: true)
            ->recordActions([
                ActionGroup::make([
                    StatementActions::pdf(),
                    StatementActions::sendEmail(),
                    Action::make('delete')->label('Supprimer')->icon('heroicon-o-trash')->color('danger')
                        ->visible(fn () => auth()->user()?->hasRole('super_admin'))
                        ->requiresConfirmation()
                        ->action(fn (Statement $record) => $record->delete()),
                ]),
            ])
            ->defaultSort('number', 'desc')
            ->emptyStateHeading('Aucun relevé')
            ->emptyStateDescription('Générez le relevé des factures non payées de cette entreprise.');
    }
}
