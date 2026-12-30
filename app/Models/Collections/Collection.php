<?php

declare(strict_types=1);

namespace App\Models\Collections;

use Illuminate\Database\Eloquent\Attributes\RouteKey;
use App\Concerns\CanBePublished;
use App\Concerns\ClearsCache;
use App\Concerns\DisplaysDates;
use App\Concerns\DisplaysMedia;
use App\Concerns\LinkableModel;
use App\Enums\Collections\CollectionDisplayType;
use App\Jobs\OpenGraphImages\CreateCollectionIndexPageOpenGraphImageJob;
use App\Models\Media;
use App\Scopes\LiveScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property string $description
 * @property string $meta_tags
 * @property int $recipes_count
 * @property int $blogs_count
 * @property int $eateries_count
 * @property CollectionDisplayType $display_type
 */
#[RouteKey('slug')]
class Collection extends Model implements HasMedia
{
    use CanBePublished;
    use ClearsCache;
    use DisplaysDates;
    use DisplaysMedia;

    /** @use InteractsWithMedia<Media> */
    use InteractsWithMedia;

    use LinkableModel;

    protected static function booted(): void
    {
        static::addGlobalScope(new LiveScope());

        static::saved(function (): void {
            if (config('coeliac.generate_og_images') === false) {
                return;
            }

            CreateCollectionIndexPageOpenGraphImageJob::dispatch();
        });
    }

    /** @param Builder<static> $query */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if (app(Request::class)->wantsJson()) {
            return $query->where('draft', false)->where('id', $value);
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('social')->singleFile();

        $this->addMediaCollection('primary')->singleFile()->withResponsiveImages();
    }

    public function registerMediaConversions(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): void
    {
        if ( ! $media instanceof \Spatie\MediaLibrary\MediaCollections\Models\Media || $media->extension === 'webp') {
            return;
        }

        $this
            ->addMediaConversion('webp')
            ->performOnCollections('primary')
            ->nonQueued()
            ->format('webp');
    }

    /** @return HasMany<CollectionGroup, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(CollectionGroup::class)->orderBy('position');
    }

    /** @return HasManyThrough<CollectionGroupItem, CollectionGroup, $this> */
    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(CollectionGroupItem::class, CollectionGroup::class, 'collection_id', 'collection_group_id');
    }

    protected function linkRoot(): string
    {
        return 'collection';
    }

    /** @return Attribute<string, never> */
    public function description(): Attribute
    {
        return Attribute::get(fn () => $this->long_description);
    }

    /** @return Attribute<string, never> */
    public function metaTags(): Attribute
    {
        return Attribute::get(fn () => $this->meta_keywords);
    }

    protected function cacheKey(): string
    {
        return 'collections';
    }

    protected function casts(): array
    {
        return [
            'display_on_homepage' => 'bool',
            'remove_from_homepage' => 'datetime',
            'display_type' => CollectionDisplayType::class,
        ];
    }
}
