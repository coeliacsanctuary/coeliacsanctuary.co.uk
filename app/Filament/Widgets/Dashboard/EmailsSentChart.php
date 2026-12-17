<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Models\NotificationEmail;
use Override;

class EmailsSentChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Emails Sent';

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
                    'label' => 'Emails Sent',
                    'data' => $this->series(NotificationEmail::query()),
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
