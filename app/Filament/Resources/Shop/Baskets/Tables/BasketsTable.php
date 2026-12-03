<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\Tables;

use App\Enums\Shop\OrderState;
use App\Filament\Resources\Shop\Baskets\Actions\CloseBasketAction;
use App\Filament\Tables\Columns\CountryColumn;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BasketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Basket Created')->dateTime(),

                TextColumn::make('updated_at')->label('Last Updated')->dateTime(),

                CountryColumn::make(withName: true),

                TextColumn::make('items_count')->label('Items Count')->numeric(),

                TextColumn::make('digital_items_count')->label('Digital Items Count')->numeric(),

                TextColumn::make('subtotal')->money('GBP', divideBy: 100),

                TextColumn::make('state_id')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (OrderState $state): string => $state->name())
                    ->color(fn (OrderState $state): string => match ($state) {
                        OrderState::BASKET => 'danger',
                        OrderState::EXPIRED => 'success',
                        default => 'info',
                    })
                    ->icon(fn (OrderState $state): Heroicon => match ($state) {
                        OrderState::BASKET => Heroicon::OutlinedShoppingCart,
                        OrderState::EXPIRED => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedClock,
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                CloseBasketAction::make(),
            ])
            ->toolbarActions([
                CloseBasketAction::makeBulk(),
            ]);
    }
}
