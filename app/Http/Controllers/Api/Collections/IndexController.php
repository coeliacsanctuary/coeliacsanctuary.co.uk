<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Collections;

use App\Actions\Collections\GetCollectionsForIndexAction;
use App\ResourceCollections\Collections\CollectionApiCollection;
use Illuminate\Http\Request;

class IndexController
{
    public function __invoke(Request $request, GetCollectionsForIndexAction $getCollectionsForIndexAction): CollectionApiCollection
    {
        $search = $request->has('search') ? $request->string('search')->toString() : null;

        return $getCollectionsForIndexAction->handle(resource: CollectionApiCollection::class, search: $search);
    }
}
