<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\TravelCardSearchHistories\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TravelCardSearchHistoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('term')->searchable(),

                TextColumn::make('hits')->label('Searches')->sortable(),

                TextColumn::make('created_at')->label('First Search')->dateTime()->sortable(),

                TextColumn::make('updated_at')->label('Most Recent Search')->dateTime()->sortable(),
            ]);
    }
}
