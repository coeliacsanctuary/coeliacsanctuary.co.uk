<?php

declare(strict_types=1);

namespace App\ResourceCollections\Collections;

use App\Resources\Collections\CollectionApiResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class CollectionApiCollection extends ResourceCollection
{
    #[Override]
    public $collects = CollectionApiResource::class;

    /** @return array{data: mixed} */
    public function toArray(Request $request)
    {
        return ['data' => parent::toArray($request)];
    }
}
