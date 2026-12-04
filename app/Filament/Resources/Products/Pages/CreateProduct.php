<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected float $initialQuantity = 0;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->initialQuantity = (float) ($data['quantity'] ?? 0);
        $data['quantity'] = 0;
        $data = ProductResource::applyCapturedImage($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->initialQuantity > 0) {
            $this->record->moveStock('in', $this->initialQuantity, 'Stock initial', null, null, (float) $this->record->purchase_price);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
