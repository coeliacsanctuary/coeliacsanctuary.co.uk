<?php

declare(strict_types=1);

namespace App\ResourceCollections\Collections;

use App\Resources\Collections\CollectionDetailCardViewResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class CollectionListCollection extends ResourceCollection
{
    #[Override]
    public $collects = CollectionDetailCardViewResource::class;
}
