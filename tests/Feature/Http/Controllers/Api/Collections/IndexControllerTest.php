<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api\Collections;

use App\Actions\Collections\GetCollectionsForIndexAction;
use App\ResourceCollections\Collections\CollectionApiCollection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IndexControllerTest extends TestCase
{
    #[Test]
    public function itCallsTheGetCollectionsForIndexAction(): void
    {
        $this->expectAction(GetCollectionsForIndexAction::class, return: CollectionApiCollection::make(collect()));

        $this->get(route('api.collections.index'))->assertOk();
    }
}
