<?php

namespace App\Filament\Resources\Proformas\Pages;

use App\Filament\Resources\Proformas\ProformaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProformas extends ListRecords
{
    protected static string $resource = ProformaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nouvelle proforma')];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('Toutes')];
        foreach (['draft' => 'Brouillons', 'sent' => 'Envoyées', 'accepted' => 'Acceptées', 'converted' => 'Converties', 'rejected' => 'Refusées'] as $k => $label) {
            $tabs[$k] = Tab::make($label)->modifyQueryUsing(fn (Builder $query) => $query->where('status', $k));
        }

        return $tabs;
    }
}
