<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\Schemas;

use App\Enums\Shop\OrderState;
use App\Filament\Infolists\Entries\CountryEntry;
use App\Models\Shop\ShopOrder;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BasketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('created_at')->label('Basket Created')->dateTime(),

                    TextEntry::make('updated_at')->label('Last Updated')->dateTime(),

                    CountryEntry::make(withName: true),

                    TextEntry::make('items_count')->label('Items Count')->numeric(),

                    TextEntry::make('digital_items_count')->label('Digital Items Count')->numeric(),

                    TextEntry::make('subtotal')->money('GBP', divideBy: 100),

                    TextEntry::make('state_id')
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
                ]),

            Section::make('Customer')
                ->columnSpanFull()
                ->columns(3)
                ->visible(fn (ShopOrder $record): bool => $record->customer !== null)
                ->schema([
                    TextEntry::make('customer.name')->label('Name'),

                    TextEntry::make('customer.email')->label('Email'),

                    TextEntry::make('customer.phone')->label('Phone'),
                ]),
        ]);
    }
}
