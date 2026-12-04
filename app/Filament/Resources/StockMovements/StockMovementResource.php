<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'mouvement de stock';

    protected static ?string $pluralModelLabel = 'mouvements de stock';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['product', 'user', 'invoice']))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('product.name')->label('Produit')->searchable()->weight('bold')->wrap()
                    ->description(fn (StockMovement $r) => $r->product?->reference),
                TextColumn::make('type')->label('Type')->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state)
                    ->color(fn ($state) => ['in' => 'success', 'out' => 'warning', 'adjustment' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('quantity')->label('Quantité')->numeric(2)->alignEnd()
                    ->description(fn (StockMovement $r) => (float) $r->quantity_before.' → '.(float) $r->quantity_after),
                TextColumn::make('reason')->label('Motif')->wrap()->description(fn (StockMovement $r) => $r->invoice?->number)->visibleFrom('md'),
                TextColumn::make('user.name')->label('Par')->visibleFrom('lg'),
            ])
            ->filters([
                SelectFilter::make('type')->label('Type')->options(StockMovement::TYPES),
                SelectFilter::make('product_id')->label('Produit')->relationship('product', 'name')->searchable(),
                Filter::make('period')->label('Période')
                    ->schema([
                        DatePicker::make('from')->label('Du'),
                        DatePicker::make('until')->label('Au'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
