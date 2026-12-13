<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductVariantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(static::components());
    }

    /** @return array<int, Component|\Filament\Forms\Components\Field> */
    public static function components(): array
    {
        return [
            Grid::make()
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('quantity')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    TextInput::make('title')
                        ->helperText('Leave empty for only one variant')
                        ->default('')
                        ->dehydrateStateUsing(fn (?string $state): string => $state ?? ''),

                    TextInput::make('weight')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    Toggle::make('live')
                        ->inline(false),
                ]),

            Section::make('More options')
                ->compact()
                ->collapsible()
                ->collapsed(fn (string $operation): bool => $operation !== 'create')
                ->columnSpanFull()
                ->schema([
                    Textarea::make('short_description')
                        ->label('Description')
                        ->maxLength(255)
                        ->rows(2)
                        ->nullable(),

                    KeyValue::make('icon')
                        ->nullable()
                        ->helperText('Leave blank for most occasions, lets you set an icon to display with the variant select, eg coloured circles on stickers.'),
                ]),
        ];
    }
}
