<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Tables;

use App\Models\Search\Search;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SearchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                /** @var Builder<Search> $query */
                return $query->withCount('history');
            })
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('term')->searchable(),

                TextColumn::make('history_count')->label('Number Of Searches')->sortable(),

                TextColumn::make('created_at')->label('First Searched')->dateTime()->sortable(),

                TextColumn::make('updated_at')->label('Most Recent Search')->dateTime()->sortable(),
            ]);
    }
}
