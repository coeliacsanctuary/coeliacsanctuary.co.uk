<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\RelationManagers;

use App\Models\SearchHistory;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Spatie\Geocoder\Facades\Geocoder;
use Override;

class SearchHistoryRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'history';

    #[Override]
    protected static ?string $title = 'Search History';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('lat_lng')
                    ->label('User Lat/Lng')
                    ->state(fn (SearchHistory $record): string => $record->lat ? "{$record->lat}, {$record->lng}" : 'Unknown'),

                TextColumn::make('geocoded_location')
                    ->label('User Geocoded Location')
                    ->state(function (SearchHistory $record): ?string {
                        if ( ! $record->lat) {
                            return null;
                        }

                        return Arr::get(Geocoder::getAddressForCoordinates((float) $record->lat, (float) $record->lng), 'formatted_address');
                    }),

                TextColumn::make('created_at')->dateTime(),
            ]);
    }
}
