<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;
use Override;

class PaymentProvidersChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Payment Providers';

    #[Override]
    protected string $defaultDateRange = 'lastMonth';

    /** @var array<string, string> */
    protected array $colours = [
        'Card' => '#DBBC25',
        'Link' => '#80CCFC',
        'PayPal' => '#addaf9',
        'Apple Pay' => '#17a417',
        'Google Pay' => '#237cbd',
        'Other' => '#cccccc',
    ];

    protected function getType(): string
    {
        return 'line';
    }

    /** @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>} */
    protected function getData(): array
    {
        $range = $this->dateRange();

        $periods = array_keys($range->periods());

        $results = array_map(fn (): array => array_fill_keys($periods, 0), $this->colours);

        ShopOrder::query()
            ->join('shop_payments', 'shop_payments.order_id', '=', 'shop_orders.id')
            ->whereNotNull('order_key')
            ->whereIn('state_id', [OrderState::PAID, OrderState::READY, OrderState::SHIPPED])
            ->whereBetween('shop_orders.created_at', [$range->start, $range->end])
            ->toBase()
            ->selectRaw('DATE_FORMAT(shop_orders.created_at, ?) as period, shop_payments.payment_type_id as provider, COUNT(*) as orders', [$range->sqlFormat()])
            ->groupBy('period', 'provider')
            ->get()
            ->each(function (object $row) use (&$results): void {
                /** @var object{period: string, provider: string|null, orders: int} $row */
                $provider = $this->providerName($row->provider);

                if (isset($results[$provider][$row->period])) {
                    $results[$provider][$row->period] += (int) $row->orders;
                }
            });

        $datasets = [];

        foreach ($results as $provider => $counts) {
            if (array_sum($counts) === 0) {
                continue;
            }

            $datasets[] = [
                'label' => $provider,
                'data' => array_values($counts),
                'borderColor' => $this->colours[$provider],
                'backgroundColor' => $this->colours[$provider],
                'fill' => $datasets === [] ? 'origin' : '-1',
                'tension' => 0.4,
                'pointRadius' => 0,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $this->labels(),
        ];
    }

    protected function providerName(?string $provider): string
    {
        return match ($provider) {
            'stripe', 'Card' => 'Card',
            'paypal' => 'PayPal',
            'Link', 'Apple Pay', 'Google Pay' => $provider,
            default => 'Other',
        };
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['stacked' => true, 'min' => 0, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
