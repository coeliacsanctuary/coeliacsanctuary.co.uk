<?php

declare(strict_types=1);

namespace Tests\Unit\Pipelines\EatingOut\GetEateries\Steps;

use PHPUnit\Framework\Attributes\Test;
use Override;

class CheckForMissingEateriesActionTest extends GetEateriesTestCase
{
    #[Override]
    protected int $eateriesToCreate = 1;

    #[Override]
    protected int $branchesToCreate = 9;

    #[Test]
    public function itAddsOnMissingEateries(): void
    {
        $eateries = $this->callHydrateEateriesAction();

        $this->assertCount(1, $eateries->hydrated);

        $updatedEateries = $this->callCheckForMissingEateriesAction($eateries)->hydrated;

        $this->assertCount(10, $updatedEateries);
    }
}
