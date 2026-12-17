<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\MainSite\Blogs\BlogResource;
use App\Filament\Resources\MainSite\Collections\CollectionResource;
use App\Filament\Resources\MainSite\Recipes\RecipeResource;
use App\Models\Blogs\Blog;
use App\Models\Collections\Collection as ContentCollection;
use App\Models\Recipes\Recipe;
use Carbon\CarbonImmutable;
use Filament\Resources\Resource;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;

class ScheduledContentWidget extends Widget
{
    #[Override]
    protected string $view = 'filament.widgets.dashboard.scheduled-content';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return static::scheduled()->isNotEmpty();
    }

    /** @return array{items: Collection<int, array{type: string, title: string, publishAt: string, url: string}>} */
    protected function getViewData(): array
    {
        return ['items' => static::scheduled()];
    }

    /** @return Collection<int, array{type: string, title: string, publishAt: string, url: string}> */
    protected static function scheduled(): Collection
    {
        return once(fn (): Collection => collect([
            ...static::scheduledFor(Blog::class, BlogResource::class, 'Blog'),
            ...static::scheduledFor(Recipe::class, RecipeResource::class, 'Recipe'),
            ...static::scheduledFor(ContentCollection::class, CollectionResource::class, 'Collection'),
        ])
            ->sortBy('timestamp')
            ->map(fn (array $item): array => [
                'type' => $item['type'],
                'title' => $item['title'],
                'publishAt' => $item['publishAt'],
                'url' => $item['url'],
            ])
            ->values());
    }

    /**
     * @param  class-string<Blog|Recipe|ContentCollection>  $model
     * @param  class-string<Resource>  $resource
     * @return array<int, array{type: string, title: string, publishAt: string, url: string, timestamp: int}>
     */
    protected static function scheduledFor(string $model, string $resource, string $type): array
    {
        return $model::query()
            ->withoutGlobalScopes()
            ->where('live', false)
            ->where('publish_at', '>', now())
            ->get()
            ->map(function (Model $item) use ($resource, $type): array {
                $publishAt = CarbonImmutable::parse($item->getAttribute('publish_at'));

                return [
                    'type' => $type,
                    'title' => (string) $item->getAttribute('title'),
                    'publishAt' => $publishAt->format('D j M Y, H:i'),
                    'url' => $resource::getUrl('edit', ['record' => $item]),
                    'timestamp' => $publishAt->getTimestamp(),
                ];
            })
            ->all();
    }
}
