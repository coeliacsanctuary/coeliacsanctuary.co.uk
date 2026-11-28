<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EaterySearches\Tables;

use App\Filament\Resources\EatingOut\EaterySearches\Actions\SearchHistoryAction;
use App\Models\EatingOut\EaterySearchTerm;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EaterySearchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<EaterySearchTerm> $query */
                return $query->withCount('searches');
            })
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('term')->searchable(),

                IconColumn::make('from_user_location')
                    ->label('Near Me')
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedMapPin : null)
                    ->tooltip(fn (bool $state): ?string => $state ? 'Near me' : null),

                TextColumn::make('range')->label('Search Radius'),

                TextColumn::make('searches_count')->label('Number Of Searches')->sortable(),

                TextColumn::make('created_at')->label('First Searched')->dateTime()->sortable(),

                TextColumn::make('updated_at')->label('Most Recent Search')->dateTime()->sortable(),
            ])
            ->recordActions([
                SearchHistoryAction::make(),
            ]);
    }
}
