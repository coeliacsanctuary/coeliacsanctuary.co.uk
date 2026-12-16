<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use Carbon\CarbonInterface;
use Closure;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

abstract class FilteredStatWidget extends StatsOverviewWidget
{
    public ?string $filter = '7';

    #[Override]
    protected int|string|array $columnSpan = 1;

    #[Override]
    protected int|array|null $columns = 1;

    #[Override]
    protected ?string $pollingInterval = null;

    #[Override]
    protected string $view = 'filament.widgets.filtered-stat';

    abstract protected function stat(): Stat;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        return [$this->stat()];
    }

    /** @return array{filters: array<int|string, string>} */
    protected function getViewData(): array
    {
        return [
            'filters' => [
                '7' => '7 Days',
                '30' => '30 Days',
                '90' => '90 Days',
            ],
        ];
    }

    protected function days(): int
    {
        return match ($this->filter) {
            '30' => 30,
            '90' => 90,
            default => 7,
        };
    }

    /** @param Closure(CarbonInterface, CarbonInterface): int $count */
    protected function countStat(string $label, Closure $count): Stat
    {
        $days = $this->days();

        $current = $count(now()->subDays($days), now());
        $previous = $count(now()->subDays($days * 2), now()->subDays($days)->subSecond());

        $stat = Stat::make($label, number_format($current))
            ->icon(Heroicon::OutlinedChartBar)
            ->description($this->comparison($current, $previous));

        if ($previous === 0 || $current === 0 || $current === $previous) {
            return $stat;
        }

        if ($current > $previous) {
            return $stat->descriptionIcon(Heroicon::ArrowTrendingUp)->descriptionColor('success');
        }

        return $stat->descriptionIcon(Heroicon::ArrowTrendingDown)->descriptionColor('danger');
    }

    protected function comparison(int $current, int $previous): ?string
    {
        if ($previous === 0) {
            return $current === 0 ? null : 'No Prior Data';
        }

        if ($current === 0) {
            return 'No Current Data';
        }

        $change = round((($current - $previous) / $previous) * 100, 2);

        return match (true) {
            $change > 0 => "{$change}% Increase",
            $change < 0 => abs($change) . '% Decrease',
            default => 'No Increase',
        };
    }
}
