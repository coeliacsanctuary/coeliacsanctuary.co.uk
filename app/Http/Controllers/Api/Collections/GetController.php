<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Collections;

use App\Models\Collections\Collection;
use App\Resources\Collections\CollectionApiResource;

class GetController
{
    public function __invoke(Collection $collection): CollectionApiResource
    {
        return CollectionApiResource::make($collection);
    }
}
