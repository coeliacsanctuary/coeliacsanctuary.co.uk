<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostagePriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextInput::make('max_weight')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    TextInput::make('price')
                        ->prefix('£')
                        ->numeric()
                        ->required()
                        ->formatStateUsing(fn (int|string|null $state): ?string => $state === null || $state === '' ? null : number_format((int) $state / 100, 2, '.', ''))
                        ->dehydrateStateUsing(fn (int|float|string|null $state): int => (int) round((float) $state * 100)),

                    Select::make('shipping_method_id')
                        ->label('Shipping Method')
                        ->relationship('shippingMethod', 'shipping_method')
                        ->disabled(),
                ]),
        ]);
    }
}
