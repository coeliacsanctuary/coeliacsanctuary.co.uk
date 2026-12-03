<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class ProductPriceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(static::components());
    }

    /** @return array<int, Grid> */
    public static function components(): array
    {
        return [
            Grid::make()
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('price')
                        ->prefix('£')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->formatStateUsing(fn (int|string|null $state): ?string => $state === null || $state === '' ? null : number_format((int) $state / 100, 2, '.', ''))
                        ->dehydrateStateUsing(fn (int|float|string|null $state): int => (int) round((float) $state * 100)),

                    Toggle::make('sale_price')
                        ->label('Is a Sale Price')
                        ->inline(false),

                    DatePicker::make('start_at')
                        ->default(fn (): string => now()->toDateString())
                        ->required(),

                    DatePicker::make('end_at')
                        ->nullable(),
                ]),
        ];
    }
}
