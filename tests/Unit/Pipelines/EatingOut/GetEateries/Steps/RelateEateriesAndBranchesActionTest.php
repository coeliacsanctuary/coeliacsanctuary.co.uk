<?php

declare(strict_types=1);

namespace Tests\Unit\Pipelines\EatingOut\GetEateries\Steps;

use PHPUnit\Framework\Attributes\Test;
use App\DataObjects\EatingOut\GetEateriesPipelineData;
use App\DataObjects\EatingOut\PendingEatery;
use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\NationwideBranch;
use Override;

class RelateEateriesAndBranchesActionTest extends GetEateriesTestCase
{
    #[Override]
    protected int $eateriesToCreate = 1;

    #[Override]
    protected int $branchesToCreate = 1;

    #[Test]
    public function itSortsEateries(): void
    {
        $eatery = Eatery::query()->first();
        $branch = NationwideBranch::query()->first();

        $eateries = collect([new PendingEatery(id: $eatery->id, branchId: $branch->id, ordering: 'abc')]);

        $pipelineData = new GetEateriesPipelineData(
            filters: [],
            town: $this->town,
            eateries: $eateries,
            paginator: $eateries->paginate(5),
            hydrated: $this->callHydrateEateriesAction($eateries)->hydrated,
            hydratedBranches: $this->callHydrateBranchesAction($eateries)->hydratedBranches
        );

        $result = $this->callRelateEateriesAndBranchesAction($pipelineData);

        $updatedEatery = $result->hydrated->first();

        $this->assertNotNull($updatedEatery->branch);
        $this->assertTrue($updatedEatery->branch->is($branch));
    }
}
