<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Tables;

use App\Filament\Resources\Shop\DigitalCards\Actions\PushToWalletPassesAction;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Models\Shop\ShopDigitalCard;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DigitalCardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopDigitalCard $record): string => DigitalCardResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),

                TextColumn::make('title')
                    ->searchable(['title', 'language', 'native_language']),

                TextColumn::make('type.title')
                    ->label('Type'),

                TextColumn::make('language'),

                IconColumn::make('live')->boolean(),

                TextColumn::make('product.title')
                    ->label('Physical Product')
                    ->placeholder('-'),

                TextColumn::make('price_lines')
                    ->label('Price')
                    ->getStateUsing(fn (ShopDigitalCard $record): array => DigitalCardResource::priceLines($record))
                    ->listWithLineBreaks(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                PushToWalletPassesAction::makeBulk(),
            ]);
    }
}
