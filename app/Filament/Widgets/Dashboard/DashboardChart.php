<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Concerns\InteractsWithDateRange;
use Filament\Schemas\Schema;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\ChartWidget\Concerns\HasFiltersForm;
use Override;

abstract class DashboardChart extends ChartWidget
{
    use HasFiltersForm;
    use InteractsWithDateRange;

    protected bool $hasDeferredFilters = true;

    #[Override]
    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 3];

    protected string $defaultDateRange = 'last14';

    #[Override]
    protected ?string $pollingInterval = null;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components($this->dateRangeComponents());
    }

    public function getDescription(): string
    {
        $range = $this->dateRange();

        return "{$range->label}: {$range->start->format('j M Y')} to {$range->end->format('j M Y')}";
    }

    /** @return array<int, string> */
    protected function labels(): array
    {
        return array_values($this->dateRange()->periods());
    }
}
