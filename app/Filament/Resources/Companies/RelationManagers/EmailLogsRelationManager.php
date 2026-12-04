<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\EmailLogs\EmailLogResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class EmailLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'emailLogs';

    protected static ?string $title = 'Historique des envois';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return EmailLogResource::table($table);
    }
}
