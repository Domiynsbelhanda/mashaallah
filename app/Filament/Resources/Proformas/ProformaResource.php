<?php

namespace App\Filament\Resources\Proformas;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Proformas\Pages\CreateProforma;
use App\Filament\Resources\Proformas\Pages\EditProforma;
use App\Filament\Resources\Proformas\Pages\ListProformas;
use App\Filament\Resources\Proformas\Pages\ViewProforma;
use App\Models\Invoice;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ProformaResource extends InvoiceResource
{
    protected static string $type = Invoice::TYPE_PROFORMA;

    protected static ?string $slug = 'proformas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'proforma';

    protected static ?string $pluralModelLabel = 'proformas';

    public static function getPages(): array
    {
        return [
            'index' => ListProformas::route('/'),
            'create' => CreateProforma::route('/create'),
            'view' => ViewProforma::route('/{record}'),
            'edit' => EditProforma::route('/{record}/edit'),
        ];
    }
}
