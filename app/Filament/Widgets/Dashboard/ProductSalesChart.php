<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class ProductSalesChart extends DashboardChart
{
    protected ?string $heading = 'Product Sales';

    protected string $defaultDateRange = 'lastMonth';

    protected int|string|array $columnSpan = 'full';

    /** @var array<int, string> */
    protected array $categoryColours = [
        1 => '#80CCFC',
        2 => '#addaf9',
        3 => '#f26522',
        4 => '#ff0000',
        5 => '#00ff00',
        6 => '#FFB6C1',
        7 => '#f5f5f5',
        8 => '#ecd14a',
        10 => '#186ba3',
        11 => '#ecd14a',
        12 => '#cccccc',
    ];

    protected function getType(): string
    {
        return 'bar';
    }

    /** @return array{datasets: array<int, array<string, mixed>>, labels: array<int, string>} */
    protected function getData(): array
    {
        $range = $this->dateRange();

        $sales = ShopOrderItem::query()
            ->whereHas('order', fn (Builder $query) => $query->whereHas('payment'))
            ->whereBetween('created_at', [$range->start, $range->end])
            ->toBase()
            ->selectRaw('product_id, SUM(quantity) as sold')
            ->groupBy('product_id')
            ->pluck('sold', 'product_id');

        $products = ShopProduct::query()
            ->withoutGlobalScopes()
            ->with(['categories' => fn (Relation $relation) => $relation->withoutGlobalScopes()])
            ->whereIn('id', $sales->keys())
            ->orderBy('title')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Sold',
                    'data' => $products->map(fn (ShopProduct $product): int => (int) $sales[$product->id])->all(),
                    'backgroundColor' => $products
                        ->map(fn (ShopProduct $product): string => $this->categoryColours[$product->categories->first()->id ?? 0] ?? '#cccccc')
                        ->all(),
                ],
            ],
            'labels' => $products->pluck('title')->all(),
        ];
    }

    /** @return array<string, mixed> */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'x' => ['min' => 0],
            ],
        ];
    }
}
