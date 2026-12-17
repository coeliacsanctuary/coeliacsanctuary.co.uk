<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Widgets;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProduct;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Override;

class ProductSalesStats extends StatsOverviewWidget
{
    #[Locked]
    public ?Model $record = null;

    #[Override]
    protected ?string $pollingInterval = null;

    #[Override]
    protected int|array|null $columns = 3;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        assert($this->record instanceof ShopProduct);

        return [
            Stat::make('Quantity Available', number_format((int) $this->record->variants()->withoutGlobalScopes()->sum('quantity'))),
            Stat::make('Total Sold', number_format($this->sold())),
            Stat::make('Sold in last month', number_format($this->sold(lastMonth: true))),
        ];
    }

    protected function sold(bool $lastMonth = false): int
    {
        assert($this->record instanceof ShopProduct);

        return (int) ShopProduct::query()
            ->withoutGlobalScopes()
            ->whereKey($this->record->getKey())
            ->select(['total' => ProductResource::soldQuery('product_id', 'shop_products.id', $lastMonth)])
            ->toBase()
            ->value('total');
    }
}
