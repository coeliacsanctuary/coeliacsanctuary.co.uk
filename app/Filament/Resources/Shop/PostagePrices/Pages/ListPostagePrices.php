<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Pages;

use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListPostagePrices extends ListRecords
{
    #[Override]
    protected static string $resource = PostagePriceResource::class;
}
