<?php

declare(strict_types=1);

namespace App\Filament\Resources\Search\Searches\Widgets;

use App\Models\Search\Search;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Override;

class SearchesPerWeekChart extends ChartWidget
{
    #[Locked]
    public ?Model $record = null;

    #[Override]
    protected ?string $heading = 'Searches per week';

    #[Override]
    protected ?string $maxHeight = '200px';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'min' => 0,
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }

    /** @return array{datasets: array<int, array{label: string, data: array<int, int>}>, labels: array<int, string>} */
    protected function getData(): array
    {
        assert($this->record instanceof Search);

        $start = today()->subYear()->startOfWeek();
        $end = today()->endOfWeek();

        $searches = $this->record->history()
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('week')
            ->select([
                DB::raw('YEARWEEK(`created_at`, 3) as week'),
                DB::raw('COUNT(*) as total'),
            ])
            ->toBase()
            ->pluck('total', 'week');

        $labels = [];
        $data = [];

        for ($week = $start->copy(); $week->lessThanOrEqualTo($end); $week->addWeek()) {
            $labels[] = $week->format('d/m/y');
            $data[] = (int) ($searches[$week->format('oW')] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Searches',
                    'data' => $data,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
