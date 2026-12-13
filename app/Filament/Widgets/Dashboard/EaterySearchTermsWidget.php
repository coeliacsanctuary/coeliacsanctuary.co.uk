<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Dto\DateRangeDto;
use App\Models\EatingOut\EaterySearch;
use App\Models\EatingOut\EaterySearchTerm;
use Illuminate\Support\Collection;

class EaterySearchTermsWidget extends SearchTermsWidget
{
    protected function heading(): string
    {
        return 'Eating Out Search';
    }

    /** @return Collection<int, object{term: string, searches: int}> */
    protected function topTerms(DateRangeDto $range): Collection
    {
        /** @var Collection<int, object{term: string, searches: int}> */
        return EaterySearchTerm::query()
            ->join('wheretoeat_searches', 'wheretoeat_searches.search_term_id', '=', 'wheretoeat_search_terms.id')
            ->whereBetween('wheretoeat_searches.created_at', [$range->start, $range->end])
            ->toBase()
            ->selectRaw('wheretoeat_search_terms.term, COUNT(*) as searches')
            ->groupBy('wheretoeat_search_terms.term')
            ->orderByDesc('searches')
            ->limit(10)
            ->get();
    }

    protected function totalSearches(DateRangeDto $range): int
    {
        return EaterySearch::query()->whereBetween('created_at', [$range->start, $range->end])->count();
    }
}
