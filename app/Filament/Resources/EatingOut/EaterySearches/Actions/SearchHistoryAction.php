<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EaterySearches\Actions;

use App\Filament\Resources\EatingOut\EaterySearches\Widgets\SearchesPerWeekChart;
use App\Models\EatingOut\EaterySearch;
use App\Models\EatingOut\EaterySearchTerm;
use Filament\Actions\Action;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

class SearchHistoryAction
{
    public static function make(): Action
    {
        return Action::make('searchHistory')
            ->label('Search History')
            ->icon(Heroicon::Eye)
            ->color('gray')
            ->modalHeading(fn (EaterySearchTerm $record): string => $record->term)
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close')
            ->schema([
                Livewire::make(SearchesPerWeekChart::class),

                View::make('filament.actions.eatery-search-history')
                    ->viewData(fn (EaterySearchTerm $record): array => [
                        'searches' => static::recentSearches($record),
                    ]),
            ]);
    }

    /** @return array<int, string> */
    protected static function recentSearches(EaterySearchTerm $term): array
    {
        return $term->searches()
            ->latest()
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (EaterySearch $search): string => $search->created_at->format('jS M Y, H:i'))
            ->all();
    }
}
