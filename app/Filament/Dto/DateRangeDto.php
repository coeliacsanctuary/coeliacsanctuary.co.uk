<?php

declare(strict_types=1);

namespace App\Filament\Dto;

use Carbon\CarbonInterface;

readonly class DateRangeDto
{
    public function __construct(
        public string $label,
        public CarbonInterface $start,
        public CarbonInterface $end,
        public string $unit,
        public string $labelFormat,
    ) {
        //
    }

    public function sqlFormat(): string
    {
        return match ($this->unit) {
            'hour' => '%Y-%m-%d %H',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };
    }

    public function periodKey(CarbonInterface $date): string
    {
        return $date->format(match ($this->unit) {
            'hour' => 'Y-m-d H',
            'month' => 'Y-m',
            default => 'Y-m-d',
        });
    }

    /** @return array<string, string> */
    public function periods(): array
    {
        $periods = [];

        $current = $this->start->toImmutable()->startOf($this->unit);

        while ($current->lessThanOrEqualTo($this->end)) {
            $periods[$this->periodKey($current)] = $current->format($this->labelFormat);

            $current = $current->add(1, $this->unit);
        }

        return $periods;
    }
}
