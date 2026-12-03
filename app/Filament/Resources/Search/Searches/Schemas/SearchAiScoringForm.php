<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SearchAiScoringForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(4)
            ->components([
                static::score('blogs', 'Blogs Score'),

                static::score('recipes', 'Recipes Score'),

                static::score('eateries', 'Eating Out Score'),

                static::score('shop', 'Shop Score'),

                Textarea::make('explanation')
                    ->disabled()
                    ->autosize()
                    ->columnSpanFull(),
            ]);
    }

    protected static function score(string $column, string $label): TextInput
    {
        return TextInput::make($column)
            ->label($label)
            ->required()
            ->numeric()
            ->minValue(0)
            ->maxValue(100);
    }
}
