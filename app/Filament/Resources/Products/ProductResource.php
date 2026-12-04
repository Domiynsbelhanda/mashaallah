<?php

namespace App\Filament\Resources\Products;

use App\Filament\Forms\CameraCapture;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\MovementsRelationManager;
use App\Filament\Support\Money;
use App\Models\Product;
use App\Models\Setting;
use App\Support\CapturedImage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use RuntimeException;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'produit';

    protected static ?string $pluralModelLabel = 'produits';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'reference', 'brand'];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Product::query()->where('is_active', true)->lowStock()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Produits en alerte de stock';
    }

    public static function form(Schema $schema): Schema
    {
        $currency = Setting::get('default_currency', 'USD');

        return $schema->components([
            Section::make('Informations')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 2])
                ->schema([
                    TextInput::make('name')->label('Désignation')->required()->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, $set, $get, string $operation) {
                            if ($operation === 'create' && blank($get('reference'))) {
                                $set('reference', Str::upper(Str::substr(Str::slug($state, ''), 0, 4)).'-'.random_int(1000, 9999));
                            }
                        }),
                    TextInput::make('reference')->label('Référence / Code')->required()->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Select::make('category_id')->label('Catégorie')
                        ->relationship('category', 'name')->searchable()->preload()
                        ->createOptionForm([TextInput::make('name')->label('Nom')->required()]),
                    TextInput::make('brand')->label('Marque')->maxLength(100),
                    Select::make('unit')->label('Unité')->options(Product::UNITS)->default('pièce')->required()->searchable(),
                    TextInput::make('location')->label('Emplacement (rayon, dépôt…)')->maxLength(100),
                    Textarea::make('description')->label('Description')->rows(3)->columnSpanFull(),
                ]),
            Section::make('Image')
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    FileUpload::make('image')->label('Importer une image')->image()->imageEditor()
                        ->disk('public')->directory('products')->maxSize(6144),
                    CameraCapture::make('image_capture')->label('Ou prendre une photo')
                        ->helperText('Caméra du téléphone ou webcam. Remplace l\'image importée.'),
                    Toggle::make('is_active')->label('Produit actif')->default(true),
                ]),
            Section::make('Stock')
                ->columns(['default' => 1, 'md' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextInput::make('quantity')->label('Quantité initiale')->numeric()->default(0)->minValue(0)
                        ->helperText('Ensuite, utilisez les actions « Entrée » / « Sortie » pour garder l\'historique.')
                        ->visibleOn('create')->columnSpanFull(),
                    TextInput::make('quantity_display')->label('Quantité en stock')->disabled()->dehydrated(false)
                        ->formatStateUsing(fn (?Product $record) => $record ? rtrim(rtrim(number_format((float) $record->quantity, 2, '.', ' '), '0'), '.').' '.$record->unit : null)
                        ->visibleOn('edit'),
                    TextInput::make('alert_quantity')->label('Seuil d\'alerte')->numeric()->default(5)->minValue(0)->required(),
                ]),
            Section::make('Prix ('.$currency.')')
                ->description('La plage de prix encadre le prix de vente autorisé sur les factures et proformas.')
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpan(['default' => 'full', 'lg' => 2])
                ->schema([
                    TextInput::make('purchase_price')->label('Prix d\'achat')->numeric()->default(0)->minValue(0)->prefix($currency),
                    TextInput::make('min_price')->label('Prix de vente minimum')->numeric()->default(0)->minValue(0)->required()->prefix($currency)->live(onBlur: true),
                    TextInput::make('max_price')->label('Prix de vente maximum')->numeric()->default(0)->minValue(0)->required()->prefix($currency)
                        ->gte('min_price')->validationMessages(['gte' => 'Le prix maximum doit être supérieur ou égal au minimum.']),
                ]),
        ])->columns(['default' => 1, 'lg' => 3]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category'))
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square()->imageSize(44)
                    ->defaultImageUrl(asset('images/favicon.png'))->visibleFrom('sm'),
                TextColumn::make('name')->label('Produit')->searchable(['name', 'reference', 'brand'])->sortable()->weight('bold')
                    ->description(fn (Product $r) => $r->reference.($r->brand ? ' · '.$r->brand : ''))
                    ->wrap(),
                TextColumn::make('category.name')->label('Catégorie')->badge()->color('gray')->sortable()->visibleFrom('md'),
                TextColumn::make('quantity')->label('Stock')->sortable()->alignEnd()
                    ->formatStateUsing(fn ($state, Product $r) => rtrim(rtrim(number_format((float) $state, 2, ',', ' '), '0'), ',').' '.$r->unit)
                    ->badge()
                    ->color(fn (Product $r) => (float) $r->quantity <= 0 ? 'danger' : ($r->isLowStock() ? 'warning' : 'success')),
                TextColumn::make('min_price')->label('Plage de prix')->alignEnd()
                    ->formatStateUsing(fn (Product $r) => $r->price_range.' '.Setting::get('default_currency'))
                    ->sortable(),
                TextColumn::make('stock_value')->label('Valeur stock')->alignEnd()->visibleFrom('lg')
                    ->state(fn (Product $r) => (float) $r->quantity * (float) $r->purchase_price)
                    ->formatStateUsing(fn ($state) => Money::format($state, Setting::get('default_currency'))),
                IconColumn::make('is_active')->label('Actif')->boolean()->visibleFrom('lg'),
                TextColumn::make('updated_at')->label('Modifié')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Catégorie')->relationship('category', 'name')->preload(),
                Filter::make('low_stock')->label('En alerte de stock')->toggle()
                    ->query(fn (Builder $query) => $query->lowStock()),
                Filter::make('out_of_stock')->label('En rupture')->toggle()
                    ->query(fn (Builder $query) => $query->where('quantity', '<=', 0)),
                TernaryFilter::make('is_active')->label('Actif'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    static::stockAction('in'),
                    static::stockAction('out'),
                    static::stockAction('adjustment'),
                    EditAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->defaultSort('name')
            ->striped()
            ->paginated([25, 50, 100]);
    }

    public static function stockAction(string $type): Action
    {
        $config = [
            'in' => ['Entrée de stock', 'heroicon-o-arrow-down-tray', 'success', 'Quantité reçue'],
            'out' => ['Sortie de stock', 'heroicon-o-arrow-up-tray', 'warning', 'Quantité sortie'],
            'adjustment' => ['Inventaire / ajustement', 'heroicon-o-scale', 'gray', 'Nouvelle quantité réelle'],
        ][$type];

        return Action::make('stock_'.$type)
            ->label($config[0])
            ->icon($config[1])
            ->color($config[2])
            ->authorize(fn (Product $record) => auth()->user()?->can('update', $record))
            ->modalWidth('md')
            ->schema([
                TextInput::make('quantity')->label($config[3])->numeric()->required()
                    ->minValue($type === 'adjustment' ? 0 : 0.01)
                    ->suffix(fn (Product $record) => $record->unit)
                    ->helperText(fn (Product $record) => 'Stock actuel : '.(float) $record->quantity.' '.$record->unit),
                TextInput::make('unit_cost')->label('Coût unitaire d\'achat')->numeric()->minValue(0)->visible($type === 'in')
                    ->default(fn (Product $record) => $record->purchase_price),
                Select::make('reason')->label('Motif')->required()->options(match ($type) {
                    'in' => ['Achat fournisseur' => 'Achat fournisseur', 'Retour client' => 'Retour client', 'Transfert' => 'Transfert', 'Autre' => 'Autre'],
                    'out' => ['Vente comptoir' => 'Vente comptoir', 'Casse / perte' => 'Casse / perte', 'Usage interne' => 'Usage interne', 'Transfert' => 'Transfert', 'Autre' => 'Autre'],
                    'adjustment' => ['Inventaire' => 'Inventaire', 'Correction' => 'Correction'],
                })->default(match ($type) { 'in' => 'Achat fournisseur', 'out' => 'Vente comptoir', 'adjustment' => 'Inventaire' }),
                Textarea::make('note')->label('Note')->rows(2),
            ])
            ->action(function (Product $record, array $data) use ($type) {
                try {
                    $record->moveStock($type, (float) $data['quantity'], $data['reason'], null, $data['note'] ?? null, isset($data['unit_cost']) ? (float) $data['unit_cost'] : null);
                    if ($type === 'in' && filled($data['unit_cost'] ?? null)) {
                        $record->update(['purchase_price' => $data['unit_cost']]);
                    }
                    Notification::make()->success()->title('Stock mis à jour')
                        ->body($record->name.' : '.(float) $record->fresh()->quantity.' '.$record->unit)->send();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Opération impossible')->body($e->getMessage())->send();
                }
            });
    }

    /** Remplace l'image par la photo prise avec la caméra, si présente. */
    public static function applyCapturedImage(array $data): array
    {
        if ($path = CapturedImage::store($data['image_capture'] ?? null, 'public', 'products', $data['name'] ?? null)) {
            $data['image'] = $path;
        }
        unset($data['image_capture']);

        return $data;
    }

    public static function getRelations(): array
    {
        return [MovementsRelationManager::class];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
