<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Baskets\Pages;

use App\Filament\Resources\Shop\Baskets\BasketResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListBaskets extends ListRecords
{
    #[Override]
    protected static string $resource = BasketResource::class;
}
