<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Dto\DateRangeDto;
use App\Models\Shop\ShopOrderDigitalItem;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Override;

class ProductSalesChart extends DashboardChart
{
    #[Override]
    protected ?string $heading = 'Product Sales';

    #[Override]
    protected string $defaultDateRange = 'lastMonth';

    #[Override]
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

        $physical = ShopProduct::query()
            ->withoutGlobalScopes()
            ->with(['categories' => fn (Relation $relation) => $relation->withoutGlobalScopes()])
            ->whereIn('id', $sales->keys())
            ->get()
            ->map(fn (ShopProduct $product): array => [
                'label' => $product->title,
                'sold' => (int) $sales[$product->id],
                'colour' => $this->categoryColours[$product->categories->first()->id ?? 0] ?? '#cccccc',
            ]);

        $bars = $physical
            ->concat($this->digitalSales($range))
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return [
            'datasets' => [
                [
                    'label' => 'Sold',
                    'data' => $bars->pluck('sold')->all(),
                    'backgroundColor' => $bars->pluck('colour')->all(),
                ],
            ],
            'labels' => $bars->pluck('label')->all(),
        ];
    }

    /** @return Collection<int, array{label: string, sold: int, colour: string}> */
    protected function digitalSales(DateRangeDto $range): Collection
    {
        return ShopOrderDigitalItem::query()
            ->whereHas('order', fn (Builder $query) => $query->whereHas('payment'))
            ->whereBetween('shop_order_digital_items.created_at', [$range->start, $range->end])
            ->join('shop_digital_cards', 'shop_digital_cards.id', '=', 'shop_order_digital_items.digital_card_id')
            ->leftJoin('shop_digital_card_types', 'shop_digital_card_types.id', '=', 'shop_digital_cards.type_id')
            ->toBase()
            ->selectRaw('shop_digital_cards.title, shop_digital_card_types.category_id, COUNT(*) as sold')
            ->groupBy('shop_digital_cards.id', 'shop_digital_cards.title', 'shop_digital_card_types.category_id')
            ->get()
            ->map(function (object $row): array {
                /** @var object{title: string, category_id: int|null, sold: int} $row */
                return [
                    'label' => "{$row->title} (Digital)",
                    'sold' => (int) $row->sold,
                    'colour' => ($this->categoryColours[$row->category_id ?? 0] ?? '#cccccc') . '99',
                ];
            });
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
                'x' => ['min' => 0, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
