<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Models\EatingOut\EateryReview;
use Override;

class EateryReviewsChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Eatery Reviews';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>} */
    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Eatery Reviews',
                    'data' => $this->series(EateryReview::query()->withoutGlobalScopes()),
                    'borderColor' => '#80CCFC',
                    'backgroundColor' => '#80CCFC',
                ],
            ],
            'labels' => $this->labels(),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => ['min' => 0, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
