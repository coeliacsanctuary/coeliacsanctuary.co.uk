<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers\Shop;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Override;

class RefundsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'refunds';

    #[Override]
    protected static ?string $title = 'Refunds';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('amount')->label('Amount')->money('GBP', divideBy: 100),

                TextColumn::make('note')->label('Note'),

                TextColumn::make('created_at')->label('Refund Date')->dateTime(),
            ]);
    }
}
