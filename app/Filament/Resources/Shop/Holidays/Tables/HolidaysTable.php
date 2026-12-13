<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Holidays\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('start_date')->label('Start Date')->date(),

                TextColumn::make('end_date')->label('End Date')->date(),

                TextColumn::make('ship_on')->label('Ship On')->date(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
