<?php

namespace App\Filament\Resources\EmailLogs;

use App\Filament\Resources\EmailLogs\Pages\ListEmailLogs;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\EmailLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EmailLogResource extends Resource
{
    protected static ?string $model = EmailLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'envoi';

    protected static ?string $pluralModelLabel = 'historique des envois';

    protected static ?string $navigationLabel = 'Envois par e-mail';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'md' => 2])->components([
            TextEntry::make('sent_at')->label('Date')->dateTime('d/m/Y H:i')->placeholder('—'),
            TextEntry::make('status')->label('Statut')->badge()
                ->formatStateUsing(fn ($state) => $state === 'sent' ? 'Envoyé' : 'Échec')
                ->color(fn ($state) => $state === 'sent' ? 'success' : 'danger'),
            TextEntry::make('to')->label('Destinataire'),
            TextEntry::make('cc')->label('Copie')->placeholder('—'),
            TextEntry::make('invoice.number')->label('Document')->placeholder('—'),
            TextEntry::make('user.name')->label('Envoyé par')->placeholder('—'),
            TextEntry::make('subject')->label('Objet')->columnSpanFull(),
            TextEntry::make('message')->label('Message')->columnSpanFull()->prose()
                ->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
            TextEntry::make('attachments')->label('Pièces jointes')->badge()->placeholder('—')->columnSpanFull(),
            TextEntry::make('error')->label('Erreur')->color('danger')->visible(fn ($state) => filled($state))->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['invoice', 'statement', 'company', 'user']))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('invoice.number')->label('Document')->weight('bold')->searchable()
                    ->state(fn (EmailLog $r) => $r->invoice?->number ?? $r->statement?->label)
                    ->description(fn (EmailLog $r) => ['proforma' => 'Proforma', 'statement' => 'Relevé impayés'][$r->document_type] ?? 'Facture')
                    ->url(fn (EmailLog $r) => $r->invoice ? InvoiceResource::invoiceUrl($r->invoice) : ($r->statement_id ? route('documents.statement', $r->statement_id) : null)),
                TextColumn::make('company.name')->label('Entreprise')->searchable()->wrap()->visibleFrom('md'),
                TextColumn::make('to')->label('Destinataire')->searchable()->wrap()
                    ->description(fn (EmailLog $r) => $r->cc ? 'CC : '.$r->cc : null),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'sent' ? 'Envoyé' : 'Échec')
                    ->color(fn ($state) => $state === 'sent' ? 'success' : 'danger'),
                TextColumn::make('user.name')->label('Par')->visibleFrom('lg'),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(['sent' => 'Envoyé', 'failed' => 'Échec']),
                SelectFilter::make('document_type')->label('Type')->options(['invoice' => 'Factures', 'proforma' => 'Proformas', 'statement' => 'Relevés impayés']),
            ])
            ->recordActions([ViewAction::make()->modalHeading('Détail de l\'envoi')])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListEmailLogs::route('/')];
    }
}
