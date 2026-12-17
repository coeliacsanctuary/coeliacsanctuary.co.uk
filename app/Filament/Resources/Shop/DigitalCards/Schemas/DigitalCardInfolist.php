<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Schemas;

use App\Enums\Shop\DigitalCardColor;
use App\Enums\Shop\DigitalCardIcon;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopDigitalCard;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DigitalCardInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(4)
                ->schema([
                    TextEntry::make('title'),

                    TextEntry::make('slug'),

                    TextEntry::make('type.title')->label('Type'),

                    IconEntry::make('live')->boolean(),

                    TextEntry::make('language'),

                    TextEntry::make('native_language'),

                    TextEntry::make('product.title')
                        ->label('Linked Physical Product')
                        ->placeholder('-')
                        ->url(fn (ShopDigitalCard $record): ?string => $record->product ? ProductResource::getUrl('view', ['record' => $record->product]) : null),

                    TextEntry::make('price_lines')
                        ->label('Price')
                        ->getStateUsing(fn (ShopDigitalCard $record): array => DigitalCardResource::priceLines($record))
                        ->listWithLineBreaks(),
                ]),

            Section::make('Card Content')
                ->description('What the customer is buying, in the native language')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('card_title')->label('Title')->weight('bold'),

                    TextEntry::make('card_intro')->label('Intro Paragraph'),

                    Grid::make(2)->schema([
                        static::eatSection("Can't Eat", 'cant_eat'),
                        static::eatSection('Can Eat', 'can_eat'),
                    ]),

                    TextEntry::make('card_outro')->label('Outro Paragraph'),

                    TextEntry::make('card_thank_you')->label('Thank you line'),
                ]),
        ]);
    }

    protected static function eatSection(string $heading, string $prefix): Section
    {
        return Section::make($heading)
            ->columns(2)
            ->schema([
                TextEntry::make("{$prefix}_colour")
                    ->label('Section Colour')
                    ->formatStateUsing(fn (DigitalCardColor $state): string => ucfirst($state->value)),

                TextEntry::make("{$prefix}_icon")
                    ->label('Icon')
                    ->formatStateUsing(fn (DigitalCardIcon $state): string => ucfirst($state->value)),

                TextEntry::make("{$prefix}_label")->label('Label')->columnSpanFull(),

                TextEntry::make("{$prefix}_items")->label('Items')->columnSpanFull(),
            ]);
    }
}
