<?php

namespace App\Filament\Resources\Proformas\Pages;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Proformas\ProformaResource;

class CreateProforma extends CreateInvoice
{
    protected static string $resource = ProformaResource::class;
}
