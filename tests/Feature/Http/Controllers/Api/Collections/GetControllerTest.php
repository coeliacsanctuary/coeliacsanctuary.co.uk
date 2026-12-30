<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\Collections;

use App\Models\Collections\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GetControllerTest extends TestCase
{
    protected Collection $collection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();

        $this->withCollections(1);

        $this->collection = Collection::query()->first();
    }

    #[Test]
    public function itErrorsIfACollectionCantBeFound(): void
    {
        $this->get(route('api.collections.show', 'foo'))->assertNotFound();
    }

    #[Test]
    public function itErrorsIfACollectionIsntLive(): void
    {
        $this->collection->update(['live' => false]);

        $this->get(route('api.collections.show', $this->collection))->assertNotFound();
        $this->getJson(route('api.collections.show', $this->collection->id))->assertNotFound();
    }

    #[Test]
    public function itErrorsIfACollectionIsDraft(): void
    {
        $this->collection->update(['draft' => true]);

        $this->getJson(route('api.collections.show', $this->collection->id))->assertNotFound();
    }

    #[Test]
    public function itReturnsTheCollectionByItsSlug(): void
    {
        $this->get(route('api.collections.show', $this->collection))
            ->assertOk()
            ->assertJsonPath('id', $this->collection->id);
    }

    #[Test]
    public function itReturnsTheCollectionByItsIdForJsonRequests(): void
    {
        $this->getJson(route('api.collections.show', $this->collection->id))
            ->assertOk()
            ->assertExactJson([
                'id' => $this->collection->id,
                'title' => $this->collection->title,
                'link' => route('collection.show', $this->collection),
                'main_image' => $this->collection->main_image_as_webp,
                'created_at' => $this->collection->published,
                'meta_description' => $this->collection->meta_description,
                'description' => $this->collection->description,
            ]);
    }
}
