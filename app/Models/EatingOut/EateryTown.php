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
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @implements HasOpenGraphImageContract<$this>
 * @property string $image
 */
#[RouteKey('slug')]
#[Table(name: 'wheretoeat_towns')]
class EateryTown extends Model implements HasMedia, HasOpenGraphImageContract
{
    use DisplaysMedia;

    /** @use HasOpenGraphImage<$this> */
    use HasOpenGraphImage;

    /** @use InteractsWithMedia<Media> */
    use InteractsWithMedia;

    protected static function booted(): void
    {
        static::addGlobalScope(
            'hasPlaces',
            fn (Builder $builder) => $builder
                ->whereHas('liveEateries')
                ->orWhereHas('liveBranches')
        );

        static::saving(static function (self $town): EateryTown {
            if ( ! $town->slug) {
                $town->slug = Str::slug($town->town);
                $town->legacy = $town->slug;
            }

            if ( ! $town->latlng) {
                $name = "{$town->town}, {$town->county?->county}, {$town->county?->country?->country}";
                $latLng = app(LocationSearchService::class)->getLatLng($name, force: true);

                $town->latlng = $latLng->toString();
            }

            return $town;
        });

        static::saved(function (self $town): void {
            if (config('coeliac.generate_og_images') === false) {
                return;
            }

            CreateEatingOutOpenGraphImageJob::dispatch($town);
            CreateEatingOutOpenGraphImageJob::dispatch($town->county()->withoutGlobalScopes()->firstOrFail());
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
        if (app(Request::class)->wantsJson()) {
            return $query->where('id', $value);
        }

        if (app(Request::class)->route('county')) {
            /** @var ?EateryCounty $county | string */
            $county = app(Request::class)->route('county');

            if ( ! $county instanceof EateryCounty) {
                $county = EateryCounty::query()->where('slug', $county)->firstOrFail();
            }

            /** @var Builder<static> $return */
            $return = $county->towns()->where(fn (Builder $builder) => $builder->where('slug', $value)->orWhere('legacy', $value))->getQuery();

            if ($return->count() === 0) {
                $return = $return->withoutGlobalScopes();
            }

            return $return;
        }

        return $query->where('slug', $value);
    }

    /** @return HasMany<Eatery, $this> */
    public function eateries(): HasMany
    {
        return $this->hasMany(Eatery::class, 'town_id');
    }

    /** @return HasMany<NationwideBranch, $this> */
    public function nationwideBranches(): HasMany
    {
        return $this->hasMany(NationwideBranch::class, 'town_id');
    }

    /** @return HasMany<Eatery, $this> */
    public function liveEateries(): HasMany
    {
        /** @var HasMany<Eatery, $this> $relation */
        $relation = $this->hasMany(Eatery::class, 'town_id')->where('live', true);

        if ( ! request()->routeIs('eating-out.show')) {
            $relation->where('closed_down', false);
        }

        return $relation;
    }

    /** @return HasMany<NationwideBranch, $this> */
    public function liveBranches(): HasMany
    {
        return $this->hasMany(NationwideBranch::class, 'town_id')->where('live', true);
    }

    /** @return BelongsTo<EateryCounty, $this> */
    public function county(): BelongsTo
    {
        return $this->belongsTo(EateryCounty::class, 'county_id');
    }

    /** @return HasMany<EateryArea, $this> */
    public function areas(): HasMany
    {
        return $this->hasMany(EateryArea::class, 'town_id');
    }

    /** @return HasManyThrough<EateryReview, Eatery, $this> */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(EateryReview::class, Eatery::class, 'town_id', 'wheretoeat_id');
    }

    /** @return MorphMany<EateryMagicRouteRecord, $this> */
    public function magicRoutes(): MorphMany
    {
        return $this->morphMany(EateryMagicRouteRecord::class, 'location');
    }

    public function link(): string
    {
        if ($this->slug === 'nationwide') {
            return '/wheretoeat/nationwide';
        }

        return '/' . implode('/', [
            'wheretoeat',
            $this->county?->slug,
            $this->slug,
        ]);
    }

    public function absoluteLink(): string
    {
        return config('app.url') . $this->link();
    }

    public function keywords(): array
    {
        return [
            "gluten free {$this->town}", "coeliac {$this->town} eateries", "gluten free {$this->town} eateries",
            'gluten free places to eat in the uk', "gluten free places to eat in {$this->town}",
            'gluten free places to eat', 'gluten free cafes', 'gluten free restaurants', 'gluten free uk',
            'places to eat', 'cafes', 'restaurants', 'eating out', 'catering to coeliac', 'eating out uk',
            'gluten free venues', 'gluten free dining', 'gluten free directory', 'gf food',
        ];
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

    public function defaultDescription(): string
    {
        return <<<TEXT
        Looking for gluten free in **{$this->town}**? In our comprehensive eating out guide, you will find a wide range of gluten free options available at various locations in **{$this->town}**. From cafes, restaurants, attractions, to hotels, we've got you covered.
        TEXT;
    }

    /** @return Collection<int, static> */
    public function nearbyTowns(int $limit = 3): Collection
    {
        $latlng = LatLng::fromString((string)$this->latlng);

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
            ->addSelect(['id', 'town', 'county_id', 'slug'])
            ->with(['media', 'county', 'liveEateries', 'liveBranches'])
            ->whereHas('liveEateries')
            ->where('county_id', $this->county_id)
            ->whereNot('id', $this->id)
            ->whereNot('town', 'nationwide')
            ->orderBy('distance')
            ->take($limit)
            ->get();
    }
}
