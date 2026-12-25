<?php

declare(strict_types=1);

namespace App\Models\EatingOut;

use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use App\Concerns\DisplaysMedia;
use App\Concerns\HasOpenGraphImage;
use App\Contracts\HasOpenGraphImageContract;
use App\DataObjects\EatingOut\LatLng;
use App\Jobs\OpenGraphImages\CreateEatingOutOpenGraphImageJob;
use App\Models\Media;
use App\Services\EatingOut\LocationSearchService;
use Error;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @implements HasOpenGraphImageContract<$this>
 * @property string $image
 */
#[RouteKey('slug')]
#[Table(name: 'wheretoeat_counties')]
class EateryCounty extends Model implements HasMedia, HasOpenGraphImageContract
{
    use DisplaysMedia;

    /** @use HasOpenGraphImage<$this> */
    use HasOpenGraphImage;

    /** @use InteractsWithMedia<Media> */
    use InteractsWithMedia;

    protected static function booted(): void
    {
        static::addGlobalScope('hasPlaces', fn (Builder $builder) => $builder->whereHas('activeTowns'));

        static::saving(static function (self $county): EateryCounty {
            if ( ! $county->slug) {
                $county->slug = Str::slug($county->county);
                $county->legacy = $county->slug;
            }

            if ( ! $county->latlng) {
                $latLng = app(LocationSearchService::class)->getLatLng("{$county->county}, {$county->country?->country}", force: true);

                $county->latlng = $latLng->toString();
            }

            return $county;
        });

        static::saved(fn (self $county) => CreateEatingOutOpenGraphImageJob::dispatch($county));
    }

    public function registerMediaCollections(): void
    {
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

    /** @return HasMany<EateryTown, $this> */
    public function activeTowns(): HasMany
    {
        return $this->hasMany(EateryTown::class, 'county_id')
            ->where(fn (Builder $builder) => $builder
                ->whereHas('liveEateries')
                ->orWhereHas('liveBranches'))
            ->orderBy('town');
    }

    /** @return HasMany<Eatery, $this> */
    public function eateries(): HasMany
    {
        return $this->hasMany(Eatery::class, 'county_id');
    }

    /** @return HasMany<NationwideBranch, $this> */
    public function nationwideBranches(): HasMany
    {
        return $this->hasMany(NationwideBranch::class, 'county_id');
    }

    /** @return HasManyThrough<EateryReview, Eatery, $this> */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(EateryReview::class, Eatery::class, 'county_id', 'wheretoeat_id');
    }

    /** @return HasMany<EateryTown, $this> */
    public function towns(): HasMany
    {
        return $this->hasMany(EateryTown::class, 'county_id');
    }

    /** @return BelongsTo<EateryCountry, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(EateryCountry::class, 'country_id');
    }

    /** @return MorphMany<EateryMagicRouteRecord, $this> */
    public function magicRoutes(): MorphMany
    {
        return $this->morphMany(EateryMagicRouteRecord::class, 'location');
    }

    public function defaultNationwideDescription(): string
    {
        return <<<TEXT
        Discover nationwide chain restaurants, cafés and pubs offering **gluten free** options across the UK. Whether you're living with **coeliac** disease or following a gluten free diet, our guide helps you find places to eat, complete with reviews, ratings and useful information from the gluten free community.
        TEXT;
    }

    public function keywords(): array
    {
        return [
            "coeliac {$this->county}", "gluten free {$this->county}", "gluten free food {$this->county}",
            "gluten free places to eat in {$this->county}", 'gluten free places to eat', 'gluten free cafes',
            'gluten free restaurants', 'gluten free uk', 'places to eat', 'cafes', 'restaurants', 'eating out',
            'catering to coeliac', 'eating out uk', 'gluten free venues', 'gluten free dining',
            'gluten free directory', 'gf food', $this->county,
        ];
    }

    /** @return Attribute<non-falsy-string | null, never> */
    public function image(): Attribute
    {
        return Attribute::get(function () { /** @phpstan-ignore-line */
            try {
                return $this->main_image_as_webp;
            } catch (Error) { /** @phpstan-ignore-line */
                return null;
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     * @param  string  $value
     * @param  ?string  $field
     * @return Builder<static>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return $query->where(fn (Builder $builder) => $builder->where('slug', $value)->orWhere('legacy', $value));
    }

    public function link(): string
    {
        return '/' . implode('/', [
            'wheretoeat',
            $this->slug,
        ]);
    }

    public function absoluteLink(): string
    {
        return config('app.url') . $this->link();
    }

    /** @return Collection<int, static> */
    public function nearbyCounties(int $limit = 3): Collection
    {
        $latlng = LatLng::fromString((string) $this->latlng);

        return static::query()
            ->selectRaw('(
                        6371000 * acos (
                          cos ( radians(?) )
                          * cos( radians( CAST(SUBSTRING_INDEX(latlng, \',\', 1) AS DECIMAL(10,7)) ) )
                          * cos( radians( CAST(SUBSTRING_INDEX(latlng, \',\', -1) AS DECIMAL(10,7)) ) - radians(?) )
                          + sin ( radians(?) )
                          * sin( radians( CAST(SUBSTRING_INDEX(latlng, \',\', 1) AS DECIMAL(10,7)) ) )
                        )
                     ) AS distance', [
                $latlng->lat,
                $latlng->lng,
                $latlng->lat,
            ])
            ->addSelect(['id', 'county', 'slug'])
            ->with(['media'])
            ->whereHas('activeTowns')
            ->where('country_id', $this->country_id)
            ->whereNot('id', $this->id)
            ->whereNot('county', 'Nationwide')
            ->orderBy('distance')
            ->take($limit)
            ->get();
    }
}
