<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Tables;

use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use App\Models\Shop\ShopPostagePrice;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostagePricesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ShopPostagePrice $record): string => PostagePriceResource::getUrl('view', ['record' => $record]))
            ->defaultSort('max_weight')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('max_weight'),

                TextColumn::make('price')->money('GBP', divideBy: 100),

                TextColumn::make('shippingMethod.shipping_method')->label('Shipping Method'),
            ])
            ->filters([
                SelectFilter::make('shipping_method_id')
                    ->label('Shipping Method')
                    ->relationship('shippingMethod', 'shipping_method'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
