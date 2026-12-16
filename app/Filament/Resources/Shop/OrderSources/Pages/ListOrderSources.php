<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderSources\Pages;

use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListOrderSources extends ListRecords
{
    #[Override]
    protected static string $resource = OrderSourceResource::class;
}
