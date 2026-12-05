<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCardTypes\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DigitalCardTypeInfolist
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

                    TextEntry::make('category.title')->label('Physical Category'),

                    IconEntry::make('live')->boolean(),
                ]),

            Section::make('Images')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->columns(3)
                ->schema([
                    SpatieMediaLibraryImageEntry::make('primary')
                        ->label('Header Image')
                        ->collection('primary')
                        ->placeholder('-'),

                    SpatieMediaLibraryImageEntry::make('social')
                        ->label('Social Image')
                        ->collection('social')
                        ->placeholder('-'),
                ]),
        ]);
    }
}
