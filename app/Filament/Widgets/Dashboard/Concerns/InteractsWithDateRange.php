<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard\Concerns;

use App\Filament\Dto\DateRangeDto;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait InteractsWithDateRange
{
    /** @return array<string, string> */
    protected function dateRangeOptions(): array
    {
        return [
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'thisWeek' => 'So far this week',
            'thisMonth' => 'So far this month',
            'thisYear' => 'So far this year',
            'last7' => 'Past Week',
            'last14' => 'Past 2 Weeks',
            'lastMonth' => 'Past Month',
            'lastYear' => 'Past Year',
            'custom' => 'Custom',
        ];
    }

    /** @return array<int, Select|DatePicker> */
    protected function dateRangeComponents(): array
    {
        return [
            Select::make('range')
                ->label('Date range')
                ->options($this->dateRangeOptions())
                ->default($this->defaultDateRange)
                ->selectablePlaceholder(false)
                ->live(),

            DatePicker::make('from')
                ->default(today()->subDays(13))
                ->maxDate(today())
                ->visible(fn (Get $get): bool => $get('range') === 'custom'),

            DatePicker::make('to')
                ->default(today())
                ->maxDate(today())
                ->visible(fn (Get $get): bool => $get('range') === 'custom'),
        ];
    }

    protected function dateRange(): DateRangeDto
    {
        $range = $this->filters['range'] ?? $this->defaultDateRange;

        $label = $this->dateRangeOptions()[$range] ?? $this->dateRangeOptions()[$this->defaultDateRange];

        $now = CarbonImmutable::now();

        return match ($range) {
            'today' => new DateRangeDto($label, $now->startOfDay(), $now->endOfDay(), 'hour', 'ga'),
            'yesterday' => new DateRangeDto($label, $now->subDay()->startOfDay(), $now->subDay()->endOfDay(), 'hour', 'ga'),
            'thisWeek' => new DateRangeDto($label, $now->startOfWeek(), $now->endOfDay(), 'day', 'd/m'),
            'thisMonth' => new DateRangeDto($label, $now->startOfMonth(), $now->endOfDay(), 'day', 'd/m'),
            'thisYear' => new DateRangeDto($label, $now->startOfYear(), $now->endOfDay(), 'month', 'M'),
            'last7' => new DateRangeDto($label, $now->subDays(7)->startOfDay(), $now->endOfDay(), 'day', 'd/m'),
            'lastMonth' => new DateRangeDto($label, $now->subMonth()->startOfDay(), $now->endOfDay(), 'day', 'd/m'),
            'lastYear' => new DateRangeDto($label, $now->subYear()->startOfMonth(), $now->endOfMonth(), 'month', 'M y'),
            'custom' => $this->customDateRange($label),
            default => new DateRangeDto($label, $now->subDays(14)->startOfDay(), $now->endOfDay(), 'day', 'd/m'),
        };
    }

    protected function customDateRange(string $label): DateRangeDto
    {
        $from = CarbonImmutable::parse($this->filters['from'] ?? today()->subDays(13))->startOfDay();
        $to = CarbonImmutable::parse($this->filters['to'] ?? today())->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $days = $from->diffInDays($to);

        return match (true) {
            $days <= 2 => new DateRangeDto($label, $from, $to, 'hour', 'd/m ga'),
            $days <= 92 => new DateRangeDto($label, $from, $to, 'day', 'd/m'),
            default => new DateRangeDto($label, $from, $to, 'month', 'M y'),
        };
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  literal-string  $aggregate
     * @param  literal-string  $column
     * @return array<int, float>
     */
    protected function series(Builder $query, string $aggregate = 'COUNT(*)', string $column = 'created_at'): array
    {
        $range = $this->dateRange();

        $totals = $query->clone()
            ->whereBetween($column, [$range->start, $range->end])
            ->toBase()
            ->selectRaw("DATE_FORMAT({$column}, ?) as period, {$aggregate} as aggregate", [$range->sqlFormat()])
            ->groupBy('period')
            ->pluck('aggregate', 'period');

        return array_map(
            fn (string $period): float => (float) ($totals[$period] ?? 0),
            array_keys($range->periods()),
        );
    }
}
