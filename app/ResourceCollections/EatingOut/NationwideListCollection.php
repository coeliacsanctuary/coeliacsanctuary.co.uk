<?php

declare(strict_types=1);

namespace App\ResourceCollections\EatingOut;

use App\Resources\EatingOut\NationwideListResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class NationwideListCollection extends ResourceCollection
{
    #[Override]
    public $collects = NationwideListResource::class;
}
