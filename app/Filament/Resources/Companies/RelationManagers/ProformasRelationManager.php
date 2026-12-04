<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Proformas\ProformaResource;

class ProformasRelationManager extends InvoicesRelationManager
{
    protected static string $relationship = 'proformas';

    protected static ?string $title = 'Proformas';

    protected static string $documentResource = ProformaResource::class;
}
