<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\EmailLogsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Company;
use App\Models\CompanyDepartment;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string $type = Invoice::TYPE_INVOICE;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Facturation';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'facture';

    protected static ?string $pluralModelLabel = 'factures';

    protected static ?string $recordTitleAttribute = 'number';

    public static function documentType(): string
    {
        return static::$type;
    }

    public static function isProformaResource(): bool
    {
        return static::$type === Invoice::TYPE_PROFORMA;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::$type);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'order_number', 'object', 'dgi_number', 'company.name'];
    }

    public static function getNavigationBadge(): ?string
    {
        if (static::isProformaResource()) {
            return null;
        }
        $count = Invoice::query()->outstanding()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Factures non soldées';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    /** Products options cached briefly to keep the form fast. */
    protected static function productOptions(): array
    {
        return Cache::remember('invoice.product-options', 30, fn () => Product::query()
            ->where('is_active', true)->orderBy('name')
            ->get(['id', 'name', 'reference', 'quantity', 'unit'])
            ->mapWithKeys(fn (Product $p) => [$p->id => $p->name.' ['.$p->reference.'] — stock : '.(float) $p->quantity.' '.$p->unit])
            ->all());
    }

    public static function form(Schema $schema): Schema
    {
        $proforma = static::isProformaResource();

        return $schema->components([
            Hidden::make('type')->default(static::$type),
            Section::make($proforma ? 'Proforma' : 'Facture')
                ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                ->columnSpanFull()
                ->schema([
                    Select::make('company_id')->label('Entreprise cliente')
                        ->relationship('company', 'name', fn (Builder $query) => $query->where('is_active', true))
                        ->searchable()->preload()->required()
                        ->default(fn () => request()->integer('company_id') ?: null)
                        ->createOptionForm([
                            TextInput::make('name')->label('Raison sociale')->required(),
                            TextInput::make('email')->label('E-mail')->email(),
                            TextInput::make('phone')->label('Téléphone'),
                            TextInput::make('tax_number')->label('NIF'),
                            TextInput::make('rccm')->label('RCCM'),
                            TextInput::make('id_nat')->label('ID NAT'),
                        ])
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set) use ($proforma) {
                            $set('department_id', null);
                            if (! $proforma && $state && ($days = Company::find($state)?->payment_terms_days) !== null) {
                                $set('due_date', now()->addDays($days)->toDateString());
                            }
                        })
                        ->columnSpan(['default' => 1, 'md' => 2]),
                    Select::make('department_id')->label('Adressée au département')
                        ->options(fn (Get $get) => $get('company_id')
                            ? CompanyDepartment::where('company_id', $get('company_id'))->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()
                            : [])
                        ->placeholder('Toute l\'entreprise (informations par défaut)')
                        ->default(fn () => request()->integer('department_id') ?: null)
                        ->searchable()
                        ->visible(fn (Get $get) => filled($get('company_id')))
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set) use ($proforma) {
                            if (! $proforma && $state && ($days = CompanyDepartment::find($state)?->payment_terms_days) !== null) {
                                $set('due_date', now()->addDays($days)->toDateString());
                            }
                        })
                        ->createOptionForm(fn () => static::departmentFields())
                        ->createOptionUsing(fn (array $data, Get $get) => CompanyDepartment::create($data + ['company_id' => $get('company_id')])->getKey())
                        ->helperText('Contact, e-mail et adresse du département ; à défaut, ceux de l\'entreprise.')
                        ->columnSpan(['default' => 1, 'md' => 2]),
                    TextInput::make('number')->label('Numéro')->disabled()->dehydrated(false)
                        ->placeholder('Attribué automatiquement'),
                    Select::make('currency')->label('Devise')->options(Invoice::CURRENCIES)->required()
                        ->default(fn () => Setting::get('default_currency', 'USD'))->live(),
                    DatePicker::make('issue_date')->label('Date')->required()->default(now())->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('due_date')->label($proforma ? 'Valable jusqu\'au' : 'Échéance')->native(false)->displayFormat('d/m/Y')
                        ->default(fn () => now()->addDays((int) Setting::get($proforma ? 'proforma_valid_days' : 'invoice_due_days', 15)))
                        ->afterOrEqual('issue_date'),
                    TextInput::make('object')->label('Objet')->placeholder('Ex. : Fourniture de matériel électrique')->columnSpan(['default' => 1, 'md' => 2]),
                    TextInput::make('order_number')->label('N° de commande (PO)')->placeholder('Ex. : PO014037')->maxLength(100),
                    Toggle::make('is_advance')->label('Facture d\'avance')->helperText('Acompte demandé avant livraison.')
                        ->visible(! $proforma)->inline(false),
                ]),

            Section::make('Articles')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->relationship('items')
                        ->orderColumn('sort')
                        ->addActionLabel('Ajouter une ligne')
                        ->defaultItems(1)
                        ->minItems(1)
                        ->reorderable()
                        ->cloneable()
                        ->collapsible()
                        ->itemLabel(fn (array $state) => $state['description'] ?? null)
                        ->columns(['default' => 2, 'md' => 12])
                        ->live(debounce: 500)
                        ->schema([
                            Select::make('product_id')->label('Produit du stock')
                                ->options(fn () => static::productOptions())
                                ->searchable()
                                ->placeholder('Article libre (hors stock)')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) {
                                    if ($product = Product::find($state)) {
                                        $set('description', $product->name);
                                        $set('unit', $product->unit);
                                        $set('unit_price', (float) $product->max_price);
                                    }
                                })
                                ->columnSpan(['default' => 2, 'md' => 5]),
                            TextInput::make('description')->label('Désignation')->required()->maxLength(255)
                                ->columnSpan(['default' => 2, 'md' => 7]),
                            TextInput::make('quantity')->label('Quantité')->numeric()->required()->default(1)->minValue(0.01)
                                ->helperText(function (Get $get) use ($proforma) {
                                    $product = $get('product_id') ? Product::find($get('product_id')) : null;
                                    if (! $product) {
                                        return null;
                                    }
                                    $warn = ! $proforma && (float) $get('quantity') > (float) $product->quantity ? ' ⚠ insuffisant' : '';

                                    return 'Dispo : '.(float) $product->quantity.' '.$product->unit.$warn;
                                })
                                ->columnSpan(['default' => 1, 'md' => 2]),
                            Select::make('unit')->label('Unité')->options(Product::UNITS)->default('pièce')
                                ->columnSpan(['default' => 1, 'md' => 2]),
                            TextInput::make('unit_price')->label('Prix unitaire')->numeric()->required()->minValue(0)
                                ->helperText(function (Get $get) {
                                    $product = $get('product_id') ? Product::find($get('product_id')) : null;

                                    return $product ? 'Plage : '.$product->price_range : null;
                                })
                                ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $product = $get('product_id') ? Product::find($get('product_id')) : null;
                                    if ($product && ! $product->isPriceInRange((float) $value)) {
                                        $fail('Le prix doit être compris entre '.$product->price_range.'.');
                                    }
                                })
                                ->columnSpan(['default' => 1, 'md' => 3]),
                            TextEntry::make('line_total')->label('Total ligne')
                                ->state(fn (Get $get) => number_format((float) $get('quantity') * (float) $get('unit_price'), 2, ',', ' ').' '.($get('../../currency') ?? ''))
                                ->weight('bold')
                                ->columnSpan(['default' => 1, 'md' => 5]),
                        ]),
                ]),

            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Section::make('Notes')
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->schema([
                            Textarea::make('notes')->label('Notes (visibles sur le document)')->rows(3),
                            Textarea::make('terms')->label('Conditions')->rows(3)
                                ->default(fn () => Setting::get($proforma ? 'proforma_terms' : 'invoice_terms')),
                        ]),
                    Section::make('Totaux')
                        ->columnSpan(1)
                        ->schema([
                            TextInput::make('discount')->label('Remise (montant)')->numeric()->default(0)->minValue(0)->live(debounce: 500),
                            TextInput::make('tax_rate')->label('TVA (%)')->numeric()->minValue(0)->maxValue(100)
                                ->default(fn () => (float) Setting::get('default_tax_rate', 16))->live(debounce: 500),
                            TextEntry::make('totals_preview')->hiddenLabel()
                                ->state(fn (Get $get) => static::previewTotals($get))
                                ->html(),
                        ]),
                ]),
        ]);
    }

    /** Champs d'un département (réutilisés dans la fiche entreprise). */
    public static function departmentFields(): array
    {
        return [
            TextInput::make('name')->label('Nom du département / service')->required()->maxLength(255)
                ->placeholder('Ex. : Achats, Comptabilité, Site de Kolwezi'),
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('contact_name')->label('Personne de contact'),
                TextInput::make('contact_position')->label('Fonction'),
                TextInput::make('email')->label('E-mail (factures)')->email(),
                TextInput::make('cc_emails')->label('Copie (CC)')->helperText('Plusieurs adresses séparées par des virgules.'),
                TextInput::make('phone')->label('Téléphone')->tel(),
                TextInput::make('payment_terms_days')->label('Délai de paiement (jours)')->numeric()->minValue(0),
            ]),
            TextInput::make('address')->label('Adresse de livraison / facturation'),
            Textarea::make('notes')->label('Notes internes')->rows(2),
            Toggle::make('is_active')->label('Actif')->default(true),
        ];
    }

    public static function previewTotals(Get $get): string
    {
        $subtotal = collect($get('items') ?? [])->sum(fn ($i) => (float) ($i['quantity'] ?? 0) * (float) ($i['unit_price'] ?? 0));
        $base = max(0, $subtotal - (float) $get('discount'));
        $tax = round($base * (float) $get('tax_rate') / 100, 2);
        $cur = $get('currency') ?? '';
        $f = fn ($v) => number_format($v, 2, ',', ' ').' '.$cur;

        return '<div style="display:grid;gap:.35rem;font-size:.9rem">'
            .'<div style="display:flex;justify-content:space-between"><span>Sous-total</span><span>'.$f($subtotal).'</span></div>'
            .'<div style="display:flex;justify-content:space-between"><span>Remise</span><span>− '.$f((float) $get('discount')).'</span></div>'
            .'<div style="display:flex;justify-content:space-between"><span>TVA '.(float) $get('tax_rate').' %</span><span>'.$f($tax).'</span></div>'
            .'<div style="display:flex;justify-content:space-between;font-weight:700;font-size:1.1rem;border-top:1px solid rgba(128,128,128,.3);padding-top:.4rem"><span>Total</span><span>'.$f($base + $tax).'</span></div>'
            .'</div>';
    }

    public static function infolist(Schema $schema): Schema
    {
        $proforma = static::isProformaResource();

        return $schema->components([
            Section::make()
                ->columns(['default' => 2, 'md' => 4])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('company.name')->label('Client')->weight('bold')
                        ->url(fn (Invoice $r) => \App\Filament\Resources\Companies\CompanyResource::getUrl('view', ['record' => $r->company_id]))
                        ->columnSpan(2),
                    TextEntry::make('status')->label('Statut')->badge()
                        ->formatStateUsing(fn (Invoice $r) => $r->status_label)
                        ->color(fn (Invoice $r) => static::statusColor($r)),
                    TextEntry::make('payment_status')->label('Paiement')->badge()->visible(! $proforma)
                        ->formatStateUsing(fn ($state, Invoice $r) => $r->is_overdue ? 'En retard' : Invoice::PAYMENT_STATUSES[$state])
                        ->color(fn ($state, Invoice $r) => $r->is_overdue ? 'danger' : static::paymentColor($state)),
                    TextEntry::make('issue_date')->label('Date')->date('d/m/Y'),
                    TextEntry::make('due_date')->label($proforma ? 'Valable jusqu\'au' : 'Échéance')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('department.name')->label('Département')->placeholder('Toute l\'entreprise')
                        ->state(fn (Invoice $r) => $r->department?->name)
                        ->helperText(fn (Invoice $r) => collect([$r->recipient_name, $r->recipient_email])->filter()->implode(' · ') ?: null),
                    TextEntry::make('order_number')->label('N° de commande')->placeholder('—')->copyable(),
                    TextEntry::make('is_advance')->label('Type')->visible(! $proforma)->badge()
                        ->formatStateUsing(fn ($state) => $state ? 'Facture d\'avance' : 'Facture')
                        ->color(fn ($state) => $state ? 'warning' : 'gray'),
                    TextEntry::make('object')->label('Objet')->placeholder('—')->columnSpan(2),
                    TextEntry::make('total')->label('Total')->weight('bold')->formatStateUsing(fn ($state, Invoice $r) => $r->money($state)),
                    TextEntry::make('amount_paid')->label('Payé')->visible(! $proforma)->formatStateUsing(fn ($state, Invoice $r) => $r->money($state)),
                    TextEntry::make('balance')->label('Reste à payer')->visible(! $proforma)->weight('bold')
                        ->state(fn (Invoice $r) => $r->balance)
                        ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                        ->formatStateUsing(fn ($state, Invoice $r) => $r->money($state)),
                    TextEntry::make('user.name')->label('Créée par')->placeholder('—'),
                    TextEntry::make('proforma.number')->label('Issue de la proforma')->visible(fn (Invoice $r) => $r->proforma_id)
                        ->url(fn (Invoice $r) => $r->proforma_id ? \App\Filament\Resources\Proformas\ProformaResource::getUrl('view', ['record' => $r->proforma_id]) : null),
                    TextEntry::make('convertedInvoice.number')->label('Facture générée')->visible(fn (Invoice $r) => $r->isProforma() && $r->convertedInvoice)
                        ->url(fn (Invoice $r) => $r->convertedInvoice ? static::invoiceUrl($r->convertedInvoice) : null),
                ]),
            Section::make('Facture normalisée DGI')
                ->visible(fn (Invoice $r) => ! $r->isProforma())
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('dgi_number')->label('N° facture normalisée')->placeholder('Non renseigné'),
                    TextEntry::make('dgi_attached_at')->label('Jointe le')->dateTime('d/m/Y H:i')->placeholder('—'),
                    TextEntry::make('dgi_file')->label('Fichier')->placeholder('Aucun fichier')
                        ->formatStateUsing(fn ($state) => $state ? 'Ouvrir le fichier' : null)
                        ->url(fn (Invoice $r) => $r->dgi_file ? route('documents.dgi', $r) : null, true)
                        ->color('primary'),
                ]),
            Section::make('Détail')
                ->columnSpanFull()
                ->schema([
                    View::make('filament.document-items'),
                ]),
            Section::make('Notes & conditions')
                ->collapsed()
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('notes')->label('Notes')->placeholder('—'),
                    TextEntry::make('terms')->label('Conditions')->placeholder('—'),
                ]),
        ]);
    }

    public static function invoiceUrl(Invoice $invoice): string
    {
        return ($invoice->isProforma() ? \App\Filament\Resources\Proformas\ProformaResource::class : InvoiceResource::class)::getUrl('view', ['record' => $invoice]);
    }

    public static function statusColor(Invoice $r): string
    {
        return match ($r->status) {
            'draft' => 'gray',
            'issued', 'sent' => 'info',
            'accepted', 'converted' => 'success',
            'cancelled', 'rejected' => 'danger',
            default => 'gray',
        };
    }

    public static function paymentColor(string $state): string
    {
        return ['paid' => 'success', 'partial' => 'warning', 'unpaid' => 'danger'][$state] ?? 'gray';
    }

    public static function table(Table $table): Table
    {
        $proforma = static::isProformaResource();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['company', 'department']))
            ->columns([
                TextColumn::make('number')->label('Numéro')->searchable()->sortable()->weight('bold')
                    ->description(fn (Invoice $r) => $r->issue_date?->format('d/m/Y')),
                ImageColumn::make('company.logo')->label('')->disk('public')->circular()->imageSize(32)
                    ->defaultImageUrl(asset('images/company-placeholder.svg'))->visibleFrom('md'),
                TextColumn::make('company.name')->label('Client')->searchable()->sortable()->wrap()
                    ->description(fn (Invoice $r) => collect([$r->department?->name, $r->object ? \Illuminate\Support\Str::limit($r->object, 40) : null])->filter()->implode(' · ') ?: null),
                TextColumn::make('order_number')->label('Commande')->searchable()->placeholder('—')->visibleFrom('md')
                    ->description(fn (Invoice $r) => $r->is_advance ? 'Avance' : null),
                TextColumn::make('total')->label('Total')->sortable()->alignEnd()->weight('bold')
                    ->formatStateUsing(fn ($state, Invoice $r) => $r->money($state))
                    ->description(fn (Invoice $r) => ! $r->isProforma() && $r->payment_status === 'partial' ? 'Reste '.$r->money($r->balance) : null),
                TextColumn::make('status')->label('Statut')->badge()
                    ->formatStateUsing(fn (Invoice $r) => $r->status_label)
                    ->color(fn (Invoice $r) => static::statusColor($r))->visibleFrom('sm'),
                TextColumn::make('payment_status')->label('Paiement')->badge()->hidden($proforma)
                    ->formatStateUsing(fn ($state, Invoice $r) => $r->is_overdue ? 'En retard' : Invoice::PAYMENT_STATUSES[$state])
                    ->color(fn ($state, Invoice $r) => $r->is_overdue ? 'danger' : static::paymentColor($state)),
                TextColumn::make('due_date')->label($proforma ? 'Validité' : 'Échéance')->date('d/m/Y')->sortable()->visibleFrom('lg'),
                IconColumn::make('dgi_file')->label('DGI')->hidden($proforma)->visibleFrom('lg')
                    ->state(fn (Invoice $r) => (bool) $r->dgi_file)->boolean()
                    ->trueIcon('heroicon-o-document-check')->falseIcon('heroicon-o-minus')
                    ->falseColor('gray'),
            ])
            ->filters([
                SelectFilter::make('company_id')->label('Client')->relationship('company', 'name')->searchable()->preload(),
                SelectFilter::make('status')->label('Statut')->options($proforma ? Invoice::PROFORMA_STATUSES : Invoice::INVOICE_STATUSES),
                SelectFilter::make('payment_status')->label('Paiement')->options(Invoice::PAYMENT_STATUSES)->hidden($proforma),
                SelectFilter::make('currency')->label('Devise')->options(Invoice::CURRENCIES),
                \Filament\Tables\Filters\TernaryFilter::make('is_advance')->label('Facture d\'avance')->hidden($proforma),
                Filter::make('period')->label('Période')
                    ->schema([
                        DatePicker::make('from')->label('Du'),
                        DatePicker::make('until')->label('Au'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('issue_date', '<=', $d))),
            ])
            ->recordUrl(fn (Invoice $r) => static::getUrl('view', ['record' => $r]))
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make()->visible(fn (Invoice $r) => $r->isEditable()),
                    DocumentActions::pdf(),
                    DocumentActions::sendEmail(),
                    DocumentActions::addPayment(),
                ]),
            ])
            ->defaultSort('issue_date', 'desc')
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return static::isProformaResource()
            ? [EmailLogsRelationManager::class]
            : [PaymentsRelationManager::class, EmailLogsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'view' => ViewInvoice::route('/{record}'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }
}
