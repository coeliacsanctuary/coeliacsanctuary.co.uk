<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DiscountCodes\Tables;

use App\Enums\Shop\DiscountCodeType;
use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Models\Shop\ShopDiscountCode;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DiscountCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopDiscountCode $record): string => DiscountCodeResource::getUrl('view', ['record' => $record]))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('code')
                    ->searchable(),

                TextColumn::make('start_at')
                    ->label('Start At')
                    ->dateTime(),

                TextColumn::make('end_at')
                    ->label('End At')
                    ->dateTime(),

                TextColumn::make('type_id')
                    ->label('Type')
                    ->formatStateUsing(fn (DiscountCodeType $state): string => $state === DiscountCodeType::PERCENTAGE ? 'Percentage' : 'Money Deduction'),

                TextColumn::make('deduction')
                    ->formatStateUsing(fn (int $state, ShopDiscountCode $record): string => $record->type_id === DiscountCodeType::PERCENTAGE ? "{$state}%" : '£' . number_format($state / 100, 2)),

                TextColumn::make('min_spend')
                    ->label('Min Spend')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'None' : '£' . number_format($state / 100, 2)),

                TextColumn::make('max_claims')
                    ->label('Max Claims')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'None' : (string) $state),

                TextColumn::make('used_count')
                    ->label('Claims')
                    ->numeric(),
            ]);
    }
}
