<?php

declare(strict_types=1);

namespace App\Actions\Collections;

use App\Models\Blogs\Blog;
use App\Models\Collections\Collection;
use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\NationwideBranch;
use App\Models\Recipes\Recipe;
use App\ResourceCollections\Collections\CollectionListCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\ResourceCollection;

class GetCollectionsForIndexAction
{
    /**
     * @template T of ResourceCollection
     * @param  class-string<T>  $resource
     * @return T
     */
    public function handle(int $perPage = 12, string $resource = CollectionListCollection::class, ?string $search = null): ResourceCollection
    {
        return new $resource(
            Collection::query()
                ->with(['media'])
                ->without(['groups', 'groups.items'])
                ->withCount([
                    'items as recipes_count' => fn (Builder $query) => $query->whereHasMorph('item', Recipe::class),
                    'items as blogs_count' => fn (Builder $query) => $query->whereHasMorph('item', Blog::class),
                    'items as eateries_count' => fn (Builder $query) => $query->whereHasMorph('item', [Eatery::class, NationwideBranch::class]),
                ])
                ->when($search, fn (Builder $builder) => $builder->where(
                    fn (Builder $builder) => $builder
                        ->where('id', $search)
                        ->orWhereLike('title', "%{$search}%")
                ))
                ->latest('updated_at')
                ->paginate($perPage)
        );
    }
}
