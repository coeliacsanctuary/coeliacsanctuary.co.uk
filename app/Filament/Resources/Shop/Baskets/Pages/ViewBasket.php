<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\Pages;

use App\Filament\Resources\Shop\Baskets\BasketResource;
use Filament\Resources\Pages\ViewRecord;
use Override;

class ViewBasket extends ViewRecord
{
    #[Override]
    protected static string $resource = BasketResource::class;
}
