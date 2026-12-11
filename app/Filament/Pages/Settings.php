<?php

namespace App\Filament\Pages;

use App\Models\Invoice;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Paramètres';

    protected static ?string $title = 'Paramètres de l\'entreprise';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    public function mount(): void
    {
        $this->form->fill(Setting::allCached());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make('Entreprise')->columns(['default' => 1, 'md' => 2])->schema([
                    TextInput::make('company_name')->label('Raison sociale')->required(),
                    TextInput::make('company_slogan')->label('Slogan'),
                    TextInput::make('company_address')->label('Adresse')->columnSpanFull(),
                    TextInput::make('company_phone')->label('Téléphone'),
                    TextInput::make('company_email')->label('E-mail')->email(),
                    TextInput::make('company_website')->label('Site web'),
                ]),
                Section::make('Identification légale')->columns(['default' => 1, 'md' => 2])->schema([
                    TextInput::make('company_rccm')->label('RCCM'),
                    TextInput::make('company_id_nat')->label('ID NAT'),
                    TextInput::make('company_tax_number')->label('N° impôt (NIF)'),
                    TextInput::make('company_vat_number')->label('N° TVA'),
                    TextInput::make('company_city')->label('Ville (en-tête des relevés)'),
                    Textarea::make('company_bank')->label('Coordonnées bancaires (pied de facture, relevés)')->rows(2)->columnSpanFull(),
                    \Filament\Forms\Components\FileUpload::make('company_stamp')->label('Cachet / sceau (PNG transparent)')
                        ->helperText('Apposé automatiquement sur les factures, proformas et relevés. Fichier privé, non public.')
                        ->disk('local')->directory('stamps')->visibility('private')->image()
                        ->acceptedFileTypes(['image/png', 'image/webp', 'image/jpeg'])->maxSize(4096)->columnSpanFull(),
                ]),
                Section::make('Relevés « Factures non payées »')->columns(['default' => 1, 'md' => 2])->schema([
                    TextInput::make('statement_last_number')->label('Dernier numéro de relevé déjà utilisé')->numeric()->minValue(0)
                        ->helperText('Ex. : 12 si le dernier relevé papier était le N°012 ; le prochain sera le N°013.'),
                    TextInput::make('statement_signatory')->label('Nom du signataire (facultatif)'),
                    Textarea::make('statement_intro')->label('Phrase d\'introduction')->rows(2)->columnSpanFull(),
                    Textarea::make('statement_closing')->label('Texte de conclusion')->rows(4)->columnSpanFull(),
                ]),
                Section::make('Facturation')->columns(['default' => 1, 'md' => 2])->schema([
                    Select::make('default_currency')->label('Devise par défaut')->options(Invoice::CURRENCIES)->required(),
                    TextInput::make('default_tax_rate')->label('TVA par défaut (%)')->numeric()->required(),
                    TextInput::make('invoice_due_days')->label('Échéance facture (jours)')->numeric(),
                    TextInput::make('proforma_valid_days')->label('Validité proforma (jours)')->numeric(),
                    Textarea::make('invoice_terms')->label('Conditions facture')->rows(3),
                    Textarea::make('proforma_terms')->label('Conditions proforma')->rows(3),
                ]),
                Section::make('E-mails')->schema([
                    Textarea::make('mail_signature')->label('Signature des e-mails')->rows(3),
                    TextInput::make('test_email')->label('Envoyer un e-mail de test à')->email()->dehydrated(false),
                    Actions::make([
                        Action::make('sendTest')->label('Envoyer le test')->icon('heroicon-o-paper-airplane')->color('gray')
                            ->action(fn () => $this->sendTestMail()),
                    ]),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([\Filament\Schemas\Components\EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label('Enregistrer')->submit('save')]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        Setting::put(collect($data)->only(array_keys(Setting::DEFAULTS))->all());
        Notification::make()->success()->title('Paramètres enregistrés')->send();
    }

    public function sendTestMail(): void
    {
        $to = $this->data['test_email'] ?? null;
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Notification::make()->warning()->title('Adresse e-mail invalide')->send();

            return;
        }
        try {
            Mail::raw("Ceci est un e-mail de test envoyé depuis la plateforme de gestion de ".Setting::get('company_name').".\n\nLa configuration SMTP fonctionne.", fn ($m) => $m->to($to)->subject('Test d\'envoi — '.Setting::get('company_name')));
            Notification::make()->success()->title('E-mail de test envoyé à '.$to)->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Échec de l\'envoi')->body($e->getMessage())->persistent()->send();
        }
    }
}
