<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Categories\Schemas;

use Filament\Infolists\Components\SpatieMediaLibraryImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('title'),

                    TextEntry::make('slug'),

                    TextEntry::make('description')->columnSpanFull(),
                ]),

            Section::make('Metas')
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->schema([
                    TextEntry::make('meta_keywords')->label('Meta Tags'),

                    TextEntry::make('meta_description'),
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
