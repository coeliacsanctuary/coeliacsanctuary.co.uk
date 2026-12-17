<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalOrders\Pages;

use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Filament\Widgets\ShopIncomeStat;
use App\Filament\Widgets\ShopSalesStat;
use Filament\Resources\Pages\ListRecords;
use Filament\Widgets\WidgetConfiguration;
use Override;

class ListDigitalOrders extends ListRecords
{
    #[Override]
    protected static string $resource = DigitalOrderResource::class;

    /** @return array<int, WidgetConfiguration> */
    protected function getHeaderWidgets(): array
    {
        return [
            ShopSalesStat::make(['digitalOnly' => true]),
            ShopIncomeStat::make(['digitalOnly' => true]),
        ];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 2;
    }
}
