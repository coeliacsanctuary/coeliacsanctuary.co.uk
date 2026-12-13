<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryAiDescriptions;

use App\Filament\Resources\EatingOut\EateryAiDescriptions\EateryAiDescriptionResource;
use App\Models\EateryAiDescription;
use App\Models\EatingOut\Eatery;
use Database\Seeders\EateryScaffoldingSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EateryAiDescriptionResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EateryScaffoldingSeeder::class);
    }

    #[Test]
    public function itShowsTheNumberOfDescriptionsInTheNavigationBadge(): void
    {
        $eatery = $this->create(Eatery::class);

        $this->create(EateryAiDescription::class, 2, ['wheretoeat_id' => $eatery->id]);

        $this->assertSame('2', EateryAiDescriptionResource::getNavigationBadge());
    }

    #[Test]
    public function itHasNoNavigationBadgeWhenThereAreNoDescriptions(): void
    {
        $this->assertNull(EateryAiDescriptionResource::getNavigationBadge());
    }

    #[Test]
    public function itShowsTheNavigationBadgeInRed(): void
    {
        $this->assertSame('danger', EateryAiDescriptionResource::getNavigationBadgeColor());
    }

    #[Test]
    public function itRegistersTheListPageOnly(): void
    {
        $this->assertSame(['index'], array_keys(EateryAiDescriptionResource::getPages()));
    }
}
