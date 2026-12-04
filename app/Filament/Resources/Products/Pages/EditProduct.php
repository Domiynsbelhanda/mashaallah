<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $old = $this->record->image;
        $data = ProductResource::applyCapturedImage($data);
        if ($old && $old !== ($data['image'] ?? null)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->data['image_capture'] = null;
    }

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
