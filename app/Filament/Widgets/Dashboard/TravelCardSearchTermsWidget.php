<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Models\Shop\TravelCardSearchTermHistory;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Override;

class TravelCardSearchTermsWidget extends Widget
{
    #[Override]
    protected string $view = 'filament.widgets.dashboard.search-terms';

    #[Override]
    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 2];

    /** @return array{heading: string, description: string, terms: Collection<int, object{term: string, searches: int}>, filterable: bool} */
    protected function getViewData(): array
    {
        /** @var Collection<int, object{term: string, searches: int}> $terms */
        $terms = TravelCardSearchTermHistory::query()
            ->toBase()
            ->select(['term', 'hits as searches'])
            ->orderByDesc('hits')
            ->limit(10)
            ->get();

        $total = (int) TravelCardSearchTermHistory::query()->sum('hits');

        return [
            'heading' => 'Travel Card Search',
            'description' => number_format($total) . ' searches, all time',
            'terms' => $terms,
            'filterable' => false,
        ];
    }
}
