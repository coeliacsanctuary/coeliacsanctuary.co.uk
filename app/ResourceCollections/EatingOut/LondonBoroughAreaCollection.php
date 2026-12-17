<?php

declare(strict_types=1);

namespace App\ResourceCollections\EatingOut;

use App\Resources\EatingOut\LondonBoroughAreaResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class LondonBoroughAreaCollection extends ResourceCollection
{
    #[Override]
    public $collects = LondonBoroughAreaResource::class;
}
