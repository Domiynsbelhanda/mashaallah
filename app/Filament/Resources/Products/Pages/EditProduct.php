<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ProductResource::stockAction('in')->after(fn () => $this->refreshFormData(['quantity_display'])),
            ProductResource::stockAction('out')->after(fn () => $this->refreshFormData(['quantity_display'])),
            ActionGroup::make([
                ProductResource::stockAction('adjustment'),
                DeleteAction::make(),
            ]),
        ];
    }
}
