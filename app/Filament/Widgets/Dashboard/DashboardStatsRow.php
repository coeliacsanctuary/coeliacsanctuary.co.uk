<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use Carbon\CarbonImmutable;
use Closure;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

abstract class DashboardStatsRow extends StatsOverviewWidget
{
    public ?string $filter = 'mtd';

    #[Override]
    protected ?string $pollingInterval = null;

    #[Override]
    protected string $view = 'filament.widgets.dashboard.stats-row';

    /** @return array{heading: string|null, filters: array<string, string>} */
    protected function getViewData(): array
    {
        return [
            'heading' => $this->heading,
            'filters' => [
                'mtd' => 'Month to date',
                'last7' => 'Last 7 days',
                'last30' => 'Last 30 days',
                'ytd' => 'Year to date',
            ],
        ];
    }

    protected function getHeading(): ?string
    {
        return null;
    }

    /** @return array{current: array{CarbonImmutable, CarbonImmutable}, previous: array{CarbonImmutable, CarbonImmutable}} */
    protected function periods(): array
    {
        $now = CarbonImmutable::now();

        return match ($this->filter) {
            'last7' => [
                'current' => [$now->subDays(7), $now],
                'previous' => [$now->subDays(14), $now->subDays(7)],
            ],
            'last30' => [
                'current' => [$now->subDays(30), $now],
                'previous' => [$now->subDays(60), $now->subDays(30)],
            ],
            'ytd' => [
                'current' => [$now->startOfYear(), $now],
                'previous' => [$now->subYearNoOverflow()->startOfYear(), $now->subYearNoOverflow()],
            ],
            default => [
                'current' => [$now->startOfMonth(), $now],
                'previous' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()],
            ],
        };
    }

    protected function comparisonLabel(): string
    {
        return match ($this->filter) {
            'last7' => 'previous 7 days',
            'last30' => 'previous 30 days',
            'ytd' => 'this point last year',
            default => 'this point last month',
        };
    }

    /**
     * @param  Closure(CarbonImmutable, CarbonImmutable): (int|float)  $calculate
     * @param  Closure(int|float): string  $format
     */
    protected function stat(string $label, Closure $calculate, Closure $format): Stat
    {
        ['current' => $current, 'previous' => $previous] = $this->periods();

        $now = $calculate(...$current);
        $before = $calculate(...$previous);

        $stat = Stat::make($label, $format($now));

        if ((float) $before === 0.0) {
            return $stat->description("{$format($before)} at {$this->comparisonLabel()}");
        }

        $change = round((($now - $before) / $before) * 100, 1);

        $description = match (true) {
            $change > 0 => "{$change}% up on {$this->comparisonLabel()}",
            $change < 0 => abs($change) . "% down on {$this->comparisonLabel()}",
            default => "Level with {$this->comparisonLabel()}",
        };

        $stat->description($description);

        if ($change > 0) {
            return $stat->descriptionIcon(Heroicon::ArrowTrendingUp)->color('success');
        }

        if ($change < 0) {
            return $stat->descriptionIcon(Heroicon::ArrowTrendingDown)->color('danger');
        }

        return $stat;
    }

    protected function count(int|float $value): string
    {
        return number_format($value);
    }
}
