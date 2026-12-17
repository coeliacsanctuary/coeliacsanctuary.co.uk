<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPaymentRefund;
use Filament\Support\RawJs;
use Override;

class IncomeChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Income';

    #[Override]
    protected string $defaultDateRange = 'lastYear';

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>} */
    protected function getData(): array
    {
        $payments = $this->series(
            ShopOrder::query()
                ->join('shop_payments', 'shop_payments.order_id', '=', 'shop_orders.id')
                ->whereNotNull('order_key')
                ->whereIn('state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED]),
            'SUM(shop_payments.total)',
            'shop_orders.created_at',
        );

        $refunds = $this->series(ShopPaymentRefund::query(), 'SUM(amount)');

        return [
            'datasets' => [
                [
                    'label' => 'Income',
                    'data' => array_map(
                        fn (float $payment, float $refund): float => ($payment - $refund) / 100,
                        $payments,
                        $refunds,
                    ),
                    'borderColor' => '#80CCFC',
                    'backgroundColor' => '#80CCFC',
                ],
            ],
            'labels' => $this->labels(),
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (context) => '£' + context.parsed.y.toFixed(2) } },
                },
                scales: {
                    y: { min: 0, ticks: { callback: (value) => '£' + value } },
                },
            }
        JS);
    }
}
