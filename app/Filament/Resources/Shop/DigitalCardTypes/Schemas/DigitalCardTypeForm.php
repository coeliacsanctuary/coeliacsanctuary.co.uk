<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Schemas;

use App\Filament\Schemas\Components\ImagesSection;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class DigitalCardTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(100),

                    TextInput::make('slug')
                        ->disabled(),

                    Select::make('category_id')
                        ->label('Physical Category')
                        ->relationship('category', 'title', fn (Builder $query) => $query->withoutGlobalScopes())
                        ->required()
                        ->helperText('Used to decide which physical products can be linked to a card of this type'),

                    Toggle::make('live'),
                ]),

            ImagesSection::make()->columnSpanFull(),
        ]);
    }
}
