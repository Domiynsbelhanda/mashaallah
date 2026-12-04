<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\StockMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Historique du stock';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'invoice']))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('type')->label('Type')->badge()
                    ->formatStateUsing(fn ($state) => StockMovement::TYPES[$state] ?? $state)
                    ->color(fn ($state) => ['in' => 'success', 'out' => 'warning', 'adjustment' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('quantity')->label('Qté')->numeric(2)->alignEnd(),
                TextColumn::make('quantity_after')->label('Stock après')->numeric(2)->alignEnd(),
                TextColumn::make('reason')->label('Motif')->description(fn (StockMovement $r) => $r->invoice?->number)->wrap(),
                TextColumn::make('user.name')->label('Par')->visibleFrom('md'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
