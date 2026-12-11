<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Filament\Resources\Companies\RelationManagers\InvoicesRelationManager;
use App\Filament\Resources\Companies\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\ProformasRelationManager;
use App\Filament\Resources\Companies\RelationManagers\EmailLogsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\DepartmentsRelationManager;
use App\Filament\Resources\Companies\RelationManagers\StatementsRelationManager;
use App\Filament\Support\Money;
use App\Models\Company;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Clients';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'entreprise';

    protected static ?string $pluralModelLabel = 'entreprises';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'rccm', 'id_nat', 'tax_number', 'email', 'contact_name'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identité')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 2])
                ->schema([
                    TextInput::make('name')->label('Raison sociale')->required()->maxLength(255)->columnSpanFull(),
                    Select::make('legal_form')->label('Forme juridique')->options(Company::LEGAL_FORMS)->searchable(),
                    TextInput::make('sector')->label('Secteur d\'activité')->maxLength(150),
                ]),
            Section::make('Logo')
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    FileUpload::make('logo')->hiddenLabel()->image()->imageEditor()
                        ->disk('public')->directory('companies')->maxSize(2048),
                    Toggle::make('is_active')->label('Client actif')->default(true),
                ]),
            Section::make('Informations légales et fiscales')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('rccm')->label('RCCM')->placeholder('CD/LSH/RCCM/24-B-00000'),
                    TextInput::make('id_nat')->label('Identification nationale (ID NAT)')->placeholder('05-H4901-N00000X'),
                    TextInput::make('tax_number')->label('Numéro impôt (NIF)')->placeholder('A0000000X'),
                    TextInput::make('vat_number')->label('N° TVA (si assujetti)'),
                ]),
            Section::make('Coordonnées')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('address')->label('Adresse')->columnSpanFull(),
                    TextInput::make('city')->label('Ville')->default('Lubumbashi'),
                    TextInput::make('province')->label('Province')->default('Haut-Katanga'),
                    TextInput::make('country')->label('Pays')->default('RD Congo'),
                    TextInput::make('website')->label('Site web')->url(),
                    TextInput::make('phone')->label('Téléphone')->tel(),
                    TextInput::make('phone_secondary')->label('Téléphone secondaire')->tel(),
                    TextInput::make('email')->label('E-mail (facturation)')->email()->columnSpanFull()
                        ->helperText('Adresse utilisée par défaut pour l\'envoi des factures et proformas.'),
                ]),
            Section::make('Personne de contact')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('contact_name')->label('Nom complet'),
                    TextInput::make('contact_position')->label('Fonction'),
                    TextInput::make('contact_phone')->label('Téléphone')->tel(),
                    TextInput::make('contact_email')->label('E-mail')->email(),
                ]),
            Section::make('Conditions commerciales')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('payment_terms_days')->label('Délai de paiement (jours)')->numeric()->minValue(0)
                        ->default(fn () => (int) Setting::get('invoice_due_days', 30)),
                    Textarea::make('notes')->label('Notes internes')->rows(3)->columnSpanFull(),
                ]),
        ])->columns(['default' => 1, 'lg' => 3]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    ImageEntry::make('logo')->hiddenLabel()->disk('public')->imageHeight(90)
                        ->defaultImageUrl(asset('images/favicon.png')),
                    TextEntry::make('name')->hiddenLabel()->weight('bold')->size('lg'),
                    TextEntry::make('legal_form')->label('Forme juridique')->placeholder('—'),
                    TextEntry::make('sector')->label('Secteur')->placeholder('—'),
                    TextEntry::make('balance')->label('Reste à payer')
                        ->state(fn (Company $record) => $record->invoices()->where('status', 'issued')->sum('total') - $record->invoices()->where('status', 'issued')->sum('amount_paid'))
                        ->formatStateUsing(fn ($state) => Money::format($state, Setting::get('default_currency')))
                        ->color(fn ($state) => $state > 0 ? 'danger' : 'success')->weight('bold'),
                ]),
            Section::make('Informations')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 2])
                ->schema([
                    TextEntry::make('rccm')->label('RCCM')->placeholder('—')->copyable(),
                    TextEntry::make('id_nat')->label('ID NAT')->placeholder('—')->copyable(),
                    TextEntry::make('tax_number')->label('N° impôt (NIF)')->placeholder('—')->copyable(),
                    TextEntry::make('vat_number')->label('N° TVA')->placeholder('—'),
                    TextEntry::make('full_address')->label('Adresse')->placeholder('—')->columnSpanFull(),
                    TextEntry::make('phone')->label('Téléphone')->placeholder('—')->url(fn ($state) => $state ? 'tel:'.$state : null),
                    TextEntry::make('email')->label('E-mail')->placeholder('—')->url(fn ($state) => $state ? 'mailto:'.$state : null),
                    TextEntry::make('contact_name')->label('Contact')->placeholder('—')
                        ->formatStateUsing(fn ($state, Company $record) => collect([$state, $record->contact_position, $record->contact_phone, $record->contact_email])->filter()->implode(' · ')),
                    TextEntry::make('payment_terms_days')->label('Délai de paiement')->suffix(' jours'),
                    TextEntry::make('notes')->label('Notes')->placeholder('—')->columnSpanFull(),
                ]),
        ])->columns(['default' => 1, 'lg' => 3]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('invoices'))
            ->columns([
                ImageColumn::make('logo')->label('')->disk('public')->circular()->imageSize(40)
                    ->defaultImageUrl(asset('images/company-placeholder.svg')),
                TextColumn::make('name')->label('Entreprise')->searchable()->sortable()->weight('bold')->wrap()
                    ->description(fn (Company $r) => collect([$r->legal_form, $r->city])->filter()->implode(' · ')),
                TextColumn::make('contact_name')->label('Contact')->searchable()->visibleFrom('md')
                    ->description(fn (Company $r) => $r->contact_phone ?: $r->phone),
                TextColumn::make('email')->label('E-mail')->searchable()->visibleFrom('lg')->copyable(),
                TextColumn::make('tax_number')->label('NIF')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rccm')->label('RCCM')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('invoices_count')->label('Factures')->badge()->sortable()->alignCenter(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Actif'), TrashedFilter::make()])
            ->recordActions([
                ActionGroup::make([ViewAction::make(), EditAction::make(), DeleteAction::make(), RestoreAction::make()]),
            ])
            ->defaultSort('name')
            ->striped();
    }

    public static function getRelations(): array
    {
        return [DepartmentsRelationManager::class, InvoicesRelationManager::class, ProformasRelationManager::class, StatementsRelationManager::class, PaymentsRelationManager::class, EmailLogsRelationManager::class];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'view' => ViewCompany::route('/{record}'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
