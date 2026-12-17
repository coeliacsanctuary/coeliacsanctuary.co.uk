<?php

declare(strict_types=1);

namespace App\ResourceCollections\Shop;

use App\Resources\Shop\ShopProductApiResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class ShopProductApiCollection extends ResourceCollection
{
    #[Override]
    public $collects = ShopProductApiResource::class;
}
