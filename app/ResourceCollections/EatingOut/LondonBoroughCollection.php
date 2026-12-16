<?php

declare(strict_types=1);

namespace App\ResourceCollections\EatingOut;

use App\Resources\EatingOut\LondonBoroughResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class LondonBoroughCollection extends ResourceCollection
{
    #[Override]
    public $collects = LondonBoroughResource::class;
}
