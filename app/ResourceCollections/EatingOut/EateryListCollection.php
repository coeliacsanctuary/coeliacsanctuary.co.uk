<?php

declare(strict_types=1);

namespace App\ResourceCollections\EatingOut;

use App\Resources\EatingOut\EateryListResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class EateryListCollection extends ResourceCollection
{
    #[Override]
    public $collects = EateryListResource::class;
}
