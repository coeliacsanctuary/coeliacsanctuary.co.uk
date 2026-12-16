<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Models\Shop\ShopOrder;
use Override;

class BasketOrdersChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Baskets vs Orders';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected ?string $maxHeight = '300px';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>} */
    protected function getData(): array
    {
        $orders = ShopOrder::query()->whereNotNull('order_key');

        return [
            'datasets' => [
                $this->dataset('Baskets', $this->series(ShopOrder::query()), '#DBBC25'),
                $this->dataset('All Orders', $this->series($orders), '#80CCFC'),
                $this->dataset('Orders', $this->series($orders->clone()->where('sent_abandoned_basket_email', false)), '#addaf9'),
                $this->dataset('Orders from abandoned baskets', $this->series($orders->clone()->where('sent_abandoned_basket_email', true)), '#787878'),
            ],
            'labels' => $this->labels(),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['min' => 0, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    /**
     * @param  array<int, float>  $data
     * @return array<string, mixed>
     */
    protected function dataset(string $label, array $data, string $colour): array
    {
        return [
            'label' => $label,
            'data' => $data,
            'borderColor' => $colour,
            'backgroundColor' => $colour,
        ];
    }
}
