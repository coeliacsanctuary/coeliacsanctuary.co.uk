<?php

declare(strict_types=1);

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Attributes\RouteKey;
use App\Concerns\ClearsCache;
use App\Concerns\DisplaysMedia;
use App\Concerns\LinkableModel;
use App\Models\Media;
use App\Scopes\LiveScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @property int $live_products
 */
#[RouteKey('slug')]
class ShopCategory extends Model implements HasMedia
{
    use ClearsCache;
    use DisplaysMedia;

    /** @use InteractsWithMedia<Media> */
    use InteractsWithMedia;

    use LinkableModel;

    protected static function booted(): void
    {
        static::addGlobalScope(new LiveScope(
            fn (Builder $builder) => $builder
                ->whereHas('products', fn (Builder $builder) => $builder->whereHas('variants'))
        ));
    }

    /** @return BelongsToMany<ShopProduct, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(ShopProduct::class, 'shop_product_categories', 'category_id', 'product_id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('social')->singleFile();

        $this->addMediaCollection('primary')->singleFile();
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

    protected function linkRoot(): string
    {
        return 'shop';
    }

    protected function cacheKey(): string
    {
        return 'categories';
    }
}
