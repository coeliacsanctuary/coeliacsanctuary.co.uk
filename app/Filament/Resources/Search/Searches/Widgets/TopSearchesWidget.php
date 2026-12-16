<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Widgets;

use App\Filament\Resources\Search\Searches\SearchResource;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Override;

class TopSearchesWidget extends TableWidget
{
    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected static ?string $heading = 'Top searches, last 30 days';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Search::query()
                ->withCount([
                    'history' => function (Builder $query): void {
                        /** @var Builder<SearchHistory> $query */
                        $query->where('created_at', '>=', now()->subDays(30));
                    },
                ])
                ->having('history_count', '>', 0)
                ->orderByDesc('history_count')
                ->limit(10))
            ->paginated(false)
            ->recordUrl(fn (Search $record): string => SearchResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('term'),

                TextColumn::make('history_count')->label('Searches'),
            ]);
    }
}
