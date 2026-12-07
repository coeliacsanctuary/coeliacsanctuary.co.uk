<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\MassDiscounts\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MassDiscountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title'),

                TextColumn::make('percentage')->suffix('%'),

                TextColumn::make('start_at')->label('Start At')->dateTime(),

                TextColumn::make('end_at')->label('End At')->dateTime(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
