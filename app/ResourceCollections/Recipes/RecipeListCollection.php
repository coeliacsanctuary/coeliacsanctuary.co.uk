<?php

declare(strict_types=1);

namespace App\ResourceCollections\Recipes;

use App\Resources\Recipes\RecipeDetailCardViewResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class RecipeListCollection extends ResourceCollection
{
    #[Override]
    public $collects = RecipeDetailCardViewResource::class;
}
