<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Proformas\ProformaResource;
use App\Models\CompanyDepartment;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DepartmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'departments';

    protected static ?string $title = 'Départements';

    protected static ?string $modelLabel = 'département';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->departments()->count() ?: null;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    protected function canManage(): bool
    {
        return (bool) auth()->user()?->can('update', $this->getOwnerRecord());
    }

    protected function canCreate(): bool
    {
        return $this->canManage();
    }

    protected function canEdit(Model $record): bool
    {
        return $this->canManage();
    }

    protected function canDelete(Model $record): bool
    {
        return $this->canManage();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(InvoiceResource::departmentFields())->columns(1);
    }

    public function table(Table $table): Table
    {
        $company = $this->getOwnerRecord();
        $fallback = fn (?string $value, ?string $default) => $value ?: ($default ? $default.' (entreprise)' : null);

        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn ($query) => $query->withCount('invoices'))
            ->columns([
                TextColumn::make('name')->label('Département')->weight('bold')->searchable()
                    ->description(fn (CompanyDepartment $r) => $r->address),
                TextColumn::make('contact_name')->label('Contact')
                    ->state(fn (CompanyDepartment $r) => $fallback($r->contact_name, $company->contact_name))
                    ->description(fn (CompanyDepartment $r) => $r->contact_name ? $r->contact_position : null)
                    ->placeholder('—'),
                TextColumn::make('email')->label('E-mail')->visibleFrom('md')
                    ->state(fn (CompanyDepartment $r) => $fallback($r->email, $company->recipient_email))
                    ->placeholder('—'),
                TextColumn::make('phone')->label('Téléphone')->visibleFrom('lg')
                    ->state(fn (CompanyDepartment $r) => $fallback($r->phone, $company->phone))
                    ->placeholder('—'),
                TextColumn::make('invoices_count')->label('Documents')->badge()->alignCenter(),
                IconColumn::make('is_active')->label('Actif')->boolean()->visibleFrom('md'),
            ])
            ->headerActions([CreateAction::make()->label('Ajouter un département')])
            ->recordActions([
                ActionGroup::make([
                    Action::make('newInvoice')->label('Nouvelle facture')->icon('heroicon-o-document-plus')
                        ->visible(fn () => auth()->user()?->can('create', Invoice::class))
                        ->url(fn (CompanyDepartment $r) => InvoiceResource::getUrl('create', ['company_id' => $r->company_id, 'department_id' => $r->id])),
                    Action::make('newProforma')->label('Nouvelle proforma')->icon('heroicon-o-document-duplicate')
                        ->visible(fn () => auth()->user()?->can('create', Invoice::class))
                        ->url(fn (CompanyDepartment $r) => ProformaResource::getUrl('create', ['company_id' => $r->company_id, 'department_id' => $r->id])),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->emptyStateHeading('Aucun département')
            ->emptyStateDescription('Ajoutez les départements ou services (Achats, Comptabilité, sites…) à qui adresser les factures. Les champs vides reprennent les informations de l\'entreprise.');
    }
}
