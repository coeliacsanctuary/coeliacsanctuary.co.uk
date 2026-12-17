<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\Eateries\RelationManagers;

use App\Filament\Resources\EatingOut\EaterySuggestedEdits\Tables\EaterySuggestedEditsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Override;

class SuggestedEditsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'suggestedEdits';

    #[Override]
    protected static ?string $title = 'Suggested Edits';

    public function table(Table $table): Table
    {
        return EaterySuggestedEditsTable::configure($table);
    }

    public function isReadOnly(): bool
    {
        return false;
    }
}
