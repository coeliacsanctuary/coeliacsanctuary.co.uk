<?php

declare(strict_types=1);

namespace App\ResourceCollections\EatingOut;

use App\Resources\EatingOut\CountyTownResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class CountyTownCollection extends ResourceCollection
{
    #[Override]
    public $collects = CountyTownResource::class;
}
