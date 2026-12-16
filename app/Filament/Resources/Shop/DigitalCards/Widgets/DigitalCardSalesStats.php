<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Widgets;

use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Models\Shop\ShopDigitalCard;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Override;

class DigitalCardSalesStats extends StatsOverviewWidget
{
    #[Locked]
    public ?Model $record = null;

    #[Override]
    protected ?string $pollingInterval = null;

    #[Override]
    protected int|array|null $columns = 2;

    /** @return array<Stat> */
    protected function getStats(): array
    {
        return [
            Stat::make('Total Sold', number_format($this->sold())),
            Stat::make('Sold in last month', number_format($this->sold(lastMonth: true))),
        ];
    }

    protected function sold(bool $lastMonth = false): int
    {
        assert($this->record instanceof ShopDigitalCard);

        return DigitalCardResource::soldItemsQuery($this->record, $lastMonth)->count();
    }
}
