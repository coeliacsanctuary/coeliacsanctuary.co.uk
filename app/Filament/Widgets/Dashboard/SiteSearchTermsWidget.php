<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Dto\DateRangeDto;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use Illuminate\Support\Collection;

class SiteSearchTermsWidget extends SearchTermsWidget
{
    protected function heading(): string
    {
        return 'Site Search';
    }

    /** @return Collection<int, object{term: string, searches: int}> */
    protected function topTerms(DateRangeDto $range): Collection
    {
        /** @var Collection<int, object{term: string, searches: int}> */
        return Search::query()
            ->join('search_histories', 'search_histories.search_id', '=', 'searches.id')
            ->whereBetween('search_histories.created_at', [$range->start, $range->end])
            ->toBase()
            ->selectRaw('searches.term, COUNT(*) as searches')
            ->groupBy('searches.id', 'searches.term')
            ->orderByDesc('searches')
            ->limit(10)
            ->get();
    }

    protected function totalSearches(DateRangeDto $range): int
    {
        return SearchHistory::query()->whereBetween('created_at', [$range->start, $range->end])->count();
    }
}
