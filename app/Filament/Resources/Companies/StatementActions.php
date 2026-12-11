<?php

namespace App\Filament\Resources\Companies;

use App\Models\Company;
use App\Models\CompanyDepartment;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Statement;
use App\Services\StatementMailer;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Throwable;

class StatementActions
{
    protected static function company($livewire): Company
    {
        return method_exists($livewire, 'getOwnerRecord') ? $livewire->getOwnerRecord() : $livewire->getRecord();
    }

    protected static function invoiceOptions(Company $company, ?int $departmentId, ?string $currency): array
    {
        return Invoice::query()->outstanding()->where('company_id', $company->id)
            ->where('currency', $currency ?: 'USD')
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->orderBy('issue_date')->get()
            ->mapWithKeys(fn (Invoice $i) => [$i->id => collect([
                ($i->is_advance ? 'Avance ' : '').$i->number,
                $i->issue_date?->format('d/m/Y'),
                $i->order_number,
                'reste '.$i->money($i->balance),
            ])->filter()->implode(' · ')])->all();
    }

    public static function canManage(): bool
    {
        return (bool) auth()->user()?->can('create', Invoice::class);
    }

    public static function generate(): Action
    {
        return Action::make('generateStatement')
            ->label('Relevé des factures non payées')
            ->icon('heroicon-o-document-chart-bar')
            ->color('warning')
            ->visible(fn () => static::canManage())
            ->modalHeading('Relevé « Factures non payées »')
            ->modalDescription('Liste les factures émises non soldées, avec leur numéro de commande. Les montants indiqués sont les restes à payer.')
            ->modalWidth('3xl')
            ->fillForm(function ($livewire) {
                $company = static::company($livewire);
                $currency = Setting::get('default_currency', 'USD');

                return [
                    'number' => Statement::nextNumber(),
                    'statement_date' => now()->toDateString(),
                    'currency' => $currency,
                    'invoice_ids' => array_keys(static::invoiceOptions($company, null, $currency)),
                    'intro' => Setting::get('statement_intro'),
                    'closing' => Setting::get('statement_closing'),
                    'signatory' => Setting::get('statement_signatory'),
                ];
            })
            ->schema(fn ($livewire) => [
                Grid::make(['default' => 1, 'md' => 3])->schema([
                    TextInput::make('number')->label('N° du relevé')->numeric()->required()->minValue(1)
                        ->rule('unique:statements,number')->validationMessages(['unique' => 'Ce numéro de relevé existe déjà.'])->prefix('N°'),
                    DatePicker::make('statement_date')->label('Date')->required()->native(false)->displayFormat('d/m/Y'),
                    Select::make('currency')->label('Devise')->options(Invoice::CURRENCIES)->required()->live()
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('invoice_ids', array_keys(static::invoiceOptions(static::company($livewire), $get('department_id'), $state)))),
                ]),
                Select::make('department_id')->label('Département')
                    ->options(fn () => static::company($livewire)->departments()->pluck('name', 'id')->all())
                    ->placeholder('Toutes les factures de l\'entreprise')
                    ->visible(fn () => static::company($livewire)->departments()->exists())
                    ->live()
                    ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('invoice_ids', array_keys(static::invoiceOptions(static::company($livewire), $state, $get('currency'))))),
                CheckboxList::make('invoice_ids')->label('Factures à inclure')
                    ->options(fn (Get $get) => static::invoiceOptions(static::company($livewire), $get('department_id'), $get('currency')))
                    ->bulkToggleable()->columns(1)->required()
                    ->validationMessages(['required' => 'Aucune facture non payée à inclure.'])
                    ->noSearchResultsMessage('Aucune facture non payée.'),
                Textarea::make('intro')->label('Introduction')->rows(2),
                Textarea::make('closing')->label('Conclusion')->rows(4),
                TextInput::make('signatory')->label('Signataire (facultatif)'),
            ])
            ->modalSubmitActionLabel('Générer le relevé')
            ->action(function (array $data, $livewire, Action $action) {
                $company = static::company($livewire);
                $lines = Statement::buildLines($company, $data['department_id'] ?? null, $data['currency'], array_map('intval', $data['invoice_ids'] ?? []));
                if (! $lines) {
                    Notification::make()->warning()->title('Aucune facture non payée sélectionnée')->send();
                    $action->halt();
                }

                $statement = new Statement([
                    'number' => (int) $data['number'],
                    'company_id' => $company->id,
                    'department_id' => $data['department_id'] ?? null,
                    'statement_date' => $data['statement_date'],
                    'currency' => $data['currency'],
                    'lines' => $lines,
                    'intro' => $data['intro'] ?? null,
                    'closing' => $data['closing'] ?? null,
                    'signatory' => $data['signatory'] ?? null,
                ]);
                $statement->fillTotalsFromLines()->save();

                Notification::make()->success()
                    ->title($statement->label.' généré')
                    ->body(count($lines).' facture(s) — total '.$statement->money($statement->total))
                    ->actions([
                        Action::make('open')->label('Ouvrir le PDF')->button()
                            ->url(route('documents.statement', $statement), shouldOpenInNewTab: true),
                    ])
                    ->persistent()
                    ->send();
            });
    }

    public static function pdf(): Action
    {
        return Action::make('pdf')->label('PDF')->icon('heroicon-o-arrow-down-tray')->color('gray')
            ->url(fn (Statement $record) => route('documents.statement', $record), shouldOpenInNewTab: true);
    }

    public static function sendEmail(): Action
    {
        return Action::make('sendStatement')
            ->label('Envoyer par e-mail')
            ->icon('heroicon-o-paper-airplane')
            ->color('info')
            ->visible(fn () => auth()->user()?->can('Send:Invoice') || auth()->user()?->hasRole('super_admin'))
            ->modalWidth('2xl')
            ->fillForm(fn (Statement $record) => [
                'to' => StatementMailer::recipient($record),
                'cc' => StatementMailer::cc($record),
                'subject' => $record->label.' — '.Setting::get('company_name'),
                'message' => StatementMailer::defaultMessage($record),
            ])
            ->schema([
                TextInput::make('to')->label('Destinataire')->email()->required(),
                TextInput::make('cc')->label('Copie (CC)')->helperText('Plusieurs adresses séparées par des virgules.'),
                TextInput::make('subject')->label('Objet')->required(),
                Textarea::make('message')->label('Message')->rows(8)->required(),
            ])
            ->modalSubmitActionLabel('Envoyer')
            ->action(function (Statement $record, array $data, Action $action) {
                try {
                    app(StatementMailer::class)->send($record, $data['to'], $data['cc'] ?? null, $data['subject'], $data['message']);
                    Notification::make()->success()->title('Relevé envoyé')->body('Envoyé à '.$data['to'])->send();
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->danger()->title('Échec de l\'envoi')->body($e->getMessage())->persistent()->send();
                    $action->halt();
                }
            });
    }
}
