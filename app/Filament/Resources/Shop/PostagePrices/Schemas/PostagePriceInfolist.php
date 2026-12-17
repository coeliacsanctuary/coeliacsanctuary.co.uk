<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostagePriceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('max_weight'),

                    TextEntry::make('price')->money('GBP', divideBy: 100),

                    TextEntry::make('shippingMethod.shipping_method')->label('Shipping Method'),
                ]),
        ]);
    }
}
