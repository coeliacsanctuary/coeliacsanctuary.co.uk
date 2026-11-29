<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Schemas;

use App\Models\Search\Search;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SearchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('term'),

                    TextEntry::make('history_count')
                        ->label('Number Of Searches')
                        ->numeric()
                        ->state(fn (Search $record): int => $record->history()->count()),

                    TextEntry::make('created_at')->label('First Searched')->dateTime(),

                    TextEntry::make('updated_at')->label('Most Recent Search')->dateTime(),
                ]),
        ]);
    }
}
