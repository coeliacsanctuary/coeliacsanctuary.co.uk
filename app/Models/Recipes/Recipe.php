<?php

declare(strict_types=1);

namespace App\Models\Recipes;

use Illuminate\Database\Eloquent\Attributes\RouteKey;
use App\Builders\Recipes\RecipeBuilder;
use App\Concerns\CanBePublished;
use App\Concerns\ClearsCache;
use App\Concerns\Comments\Commentable;
use App\Concerns\DisplaysDates;
use App\Concerns\DisplaysMedia;
use App\Concerns\Faqs\Faqable;
use App\Concerns\LinkableModel;
use App\Contracts\Comments\HasComments;
use App\Contracts\Faqs\HasFaqs;
use App\Contracts\Search\IsSearchable;
use App\Jobs\OpenGraphImages\CreateHomePageOpenGraphImageJob;
use App\Jobs\OpenGraphImages\CreateRecipeIndexPageOpenGraphImageJob;
use App\Models\Media;
use App\Scopes\LiveScope;
use App\Support\Collections\CanBeCollected;
use App\Support\Collections\Collectable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\SchemaOrg\Recipe as RecipeSchema;
use Spatie\SchemaOrg\RestrictedDiet;
use Spatie\SchemaOrg\Schema;

/**
 * @implements Collectable<$this>
 * @implements HasComments<$this>
 * @implements HasFaqs<$this>
 * @property string $servings
 * @property string $portion_size
 */
#[UseEloquentBuilder(RecipeBuilder::class)]
#[RouteKey('slug')]
class Recipe extends Model implements Collectable, HasComments, HasFaqs, HasMedia, IsSearchable
{
    /** @use CanBeCollected<$this> */
    use CanBeCollected;

    use CanBePublished;
    use ClearsCache;

    /** @use Commentable<$this> */
    use Commentable;

    use DisplaysDates;

    use DisplaysMedia;
    /** @use Faqable<$this> */
    use Faqable;

    /** @use InteractsWithMedia<Media> */
    use InteractsWithMedia;

    use LinkableModel;
    use Searchable;

    protected static function booted(): void
    {
        static::addGlobalScope(new LiveScope());

        static::saved(function (): void {
            if (config('coeliac.generate_og_images') === false) {
                return;
            }

            CreateRecipeIndexPageOpenGraphImageJob::dispatch();
            CreateHomePageOpenGraphImageJob::dispatch();
        });
    }

    /** @param Builder<static> $query */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $query = $query->where('draft', false);

        if (app(Request::class)->wantsJson()) {
            return $query->where('id', $value);
        }

        return $query->where('slug', $value);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('social')->singleFile();

        $this->addMediaCollection('primary')->singleFile();

        $this->addMediaCollection('square')->singleFile();

        $this->addMediaCollection('body');
    }

    public function registerMediaConversions(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): void
    {
        if ( ! $media instanceof \Spatie\MediaLibrary\MediaCollections\Models\Media || $media->extension === 'webp') {
            return;
        }

        $this
            ->addMediaConversion('webp')
            ->performOnCollections('primary', 'square')
            ->nonQueued()
            ->format('webp');
    }

    /** @return BelongsToMany<RecipeAllergen, $this> */
    public function allergens(): BelongsToMany
    {
        return $this->belongsToMany(
            RecipeAllergen::class,
            'recipe_assigned_allergens',
            'recipe_id',
            'allergen_type_id'
        )->withTimestamps();
    }

    /** @return Collection<int, RecipeAllergen> */
    public function containsAllergens(): Collection
    {
        return RecipeAllergen::query()
            ->get()
            ->reject(fn (RecipeAllergen $allergen): bool => $this->allergens->where('allergen', $allergen->allergen)->count() > 0);
    }

    /** @return BelongsToMany<RecipeFeature, $this> */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(
            RecipeFeature::class,
            'recipe_assigned_features',
            'recipe_id',
            'feature_type_id'
        )->withTimestamps();
    }

    /** @return BelongsToMany<RecipeMeal, $this> */
    public function meals(): BelongsToMany
    {
        return $this->belongsToMany(
            RecipeMeal::class,
            'recipe_assigned_meals',
            'recipe_id',
            'meal_type_id'
        )->withTimestamps();
    }

    /** @return HasMany<RecipeMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(RecipeMetric::class);
    }

    /** @return BelongsToMany<static, $this> */
    public function relatedRecipes(): BelongsToMany
    {
        return $this->belongsToMany(
            static::class,
            'recipes_related_recipes',
            'recipe_id',
            'related_recipe_id'
        )->withPivot('position')->orderByPivot('position')->withTimestamps();
    }

    /** @return Attribute<string, never-return> */
    public function servings(): Attribute
    {
        return Attribute::get(fn () => $this->serving_size);
    }

    /** @return Attribute<string, never-return> */
    public function portionSize(): Attribute
    {
        return Attribute::get(fn () => $this->per);
    }

    public function schema(): RecipeSchema
    {
        /** @var string $url */
        $url = config('app.url');

        return Schema::recipe()
            ->name($this->title)
            ->description($this->meta_description)
            ->image($this->main_image)
            ->author(Schema::person()->name('Alison Peters'))
            ->dateModified($this->updated_at)
            ->datePublished($this->created_at)
            ->prepTime($this->formatTimeToIso($this->prep_time)) /** @phpstan-ignore-line */
            ->cookTime($this->formatTimeToIso($this->cook_time)) /** @phpstan-ignore-line */
            ->recipeYield($this->servings)
            ->nutrition(
                Schema::nutritionInformation()
                    ->calories("{$this->nutrition->calories} calories") /** @phpstan-ignore-line */
                    ->carbohydrateContent("{$this->nutrition->carbs} grams") /** @phpstan-ignore-line */
                    ->fatContent("{$this->nutrition->fat} grams") /** @phpstan-ignore-line */
                    ->proteinContent("{$this->nutrition->protein} grams") /** @phpstan-ignore-line */
                    ->sugarContent("{$this->nutrition->sugar} grams") /** @phpstan-ignore-line */
                    ->fiberContent("{$this->nutrition->fibre} grams") /** @phpstan-ignore-line */
                    ->servingSize($this->portion_size)
            )
            ->recipeIngredient(Str::of($this->ingredients)->explode("\n")->map(fn (string $ingredient) => Str::limit($ingredient, 130))->toArray())
            ->recipeInstructions(explode("\n\n", $this->method))
            ->suitableForDiet($this->richTextSuitableFor())
            ->keywords($this->meta_tags)
            ->recipeCategory('Gluten Free')
            ->recipeCuisine('')
            ->mainEntityOfPage(Schema::webPage()->identifier($url))
            ->publisher(
                Schema::organization()
                    ->name('Coeliac Sanctuary')
                    ->logo(Schema::imageObject()->url($url . '/images/logo.svg'))
            );
    }

    /**
     * @return HasOne<RecipeNutrition, $this>
     */
    public function nutrition(): HasOne
    {
        return $this->hasOne(RecipeNutrition::class)->latest();
    }

    protected function formatTimeToIso(string $time): string
    {
        $time = str_ireplace([' and', ' a', ' half', ' (plus cooling)', ' or Overnight'], '', $time);
        $bits = explode(' ', $time);

        if (count($bits) === 4) {
            return "PT{$bits[0]}H{$bits[2]}M";
        }

        if (count($bits) === 2) {
            $unit = 'M';

            if (in_array($bits[1], ['Hour', 'Hours'], true)) {
                $unit = 'H';
            }

            return "PT{$bits[0]}{$unit}";
        }

        return 'PT';
    }

    protected function richTextSuitableFor(): array
    {
        $suitableFor[] = Schema::restrictedDiet()->identifier(RestrictedDiet::GlutenFreeDiet);

        if ( ! $this->allergens->contains('Dairy')) {
            $suitableFor[] = Schema::restrictedDiet()->identifier(RestrictedDiet::LowLactoseDiet);
        }

        if ($this->nutrition?->calories < 400) {
            $suitableFor[] = Schema::restrictedDiet()->identifier(RestrictedDiet::LowCalorieDiet);
        }

        if ($this->features->contains('Vegan')) {
            $suitableFor[] = Schema::restrictedDiet()->identifier(RestrictedDiet::VeganDiet);
        }

        if ($this->features->contains('Vegetarian')) {
            $suitableFor[] = Schema::restrictedDiet()->identifier(RestrictedDiet::VegetarianDiet);
        }

        return $suitableFor;
    }

    public function toSearchableArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'ingredients' => $this->ingredients,
            'metaTags' => $this->meta_tags,
            'updated_at' => $this->updated_at->timestamp,
            'freefrom' => $this->allergens()->get()->map(fn (RecipeAllergen $allergen) => $allergen->allergen)->join(', '),
            'features' => $this->features()->get()->map(fn (RecipeFeature $feature) => $feature->feature)->join(', '),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->live;
    }

    public function getScoutKey(): mixed
    {
        return $this->id;
    }

    protected function cacheKey(): string
    {
        return 'recipes';
    }
}
