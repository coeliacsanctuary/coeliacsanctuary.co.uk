<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Widgets;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Override;

class ProductSalesChart extends ChartWidget
{
    #[Locked]
    public ?Model $record = null;

    #[Override]
    public ?string $filter = '7';

    #[Override]
    protected ?string $heading = 'Sales';

    #[Override]
    protected ?string $maxHeight = '300px';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array<int, string> */
    protected function getFilters(): ?array
    {
        return [
            '7' => '7 Days',
            '14' => '14 Days',
            '30' => '30 Days',
            '60' => '60 Days',
            '90' => '90 Days',
        ];
    }

    public function getDescription(): ?string
    {
        $sales = $this->salesPerDay();

        return 'Latest: ' . number_format((int) array_last($sales)) . ' / Total: ' . number_format(array_sum($sales));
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
        $sales = $this->salesPerDay();

        return [
            'datasets' => [
                [
                    'label' => 'Sales',
                    'data' => array_values($sales),
                ],
            ],
            'labels' => array_keys($sales),
        ];
    }

    /** @return array<string, int> */
    protected function salesPerDay(): array
    {
        assert($this->record instanceof ShopProduct);

        $start = today()->subDays(((int) $this->filter ?: 7) - 1);

        $sales = ShopOrderItem::query()
            ->where('product_id', $this->record->id)
            ->whereRelation('order', fn (Builder $builder) => $builder->whereIn('state_id', [
                OrderState::PAID,
                OrderState::READY,
                OrderState::SHIPPED,
            ]))
            ->where('created_at', '>=', $start)
            ->groupBy('day')
            ->select([
                DB::raw('DATE(`created_at`) as day'),
                DB::raw('COUNT(*) as total'),
            ])
            ->toBase()
            ->pluck('total', 'day');

        $data = [];

        for ($date = $start->copy(); $date->lessThanOrEqualTo(today()); $date->addDay()) {
            $data[$date->format('d/m')] = (int) ($sales[$date->toDateString()] ?? 0);
        }

        return $data;
    }
}
