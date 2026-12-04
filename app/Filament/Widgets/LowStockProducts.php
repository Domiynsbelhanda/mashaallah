<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockProducts extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Produits en alerte de stock';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Product::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Product::query()->where('is_active', true)->lowStock()->orderBy('quantity'))
            ->columns([
                TextColumn::make('name')->label('Produit')->weight('bold')->description(fn (Product $r) => $r->reference)->wrap(),
                TextColumn::make('quantity')->label('Stock')->badge()->alignEnd()
                    ->formatStateUsing(fn ($state, Product $r) => (float) $state.' '.$r->unit)
                    ->color(fn ($state) => (float) $state <= 0 ? 'danger' : 'warning'),
                TextColumn::make('alert_quantity')->label('Seuil')->numeric(0)->alignEnd()->visibleFrom('md'),
            ])
            ->recordUrl(fn (Product $r) => ProductResource::getUrl('edit', ['record' => $r]))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Aucun produit en alerte 👍');
    }
}
