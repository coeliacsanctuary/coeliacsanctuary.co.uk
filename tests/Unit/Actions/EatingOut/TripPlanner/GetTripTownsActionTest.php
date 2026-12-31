<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\FindNearestTownAction;
use App\Actions\EatingOut\TripPlanner\GetTripTownsAction;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GetTripTownsActionTest extends TestCase
{
    protected array $points = [
        ['label' => 'Crewe', 'lat' => 53.1, 'lng' => -2.44],
        ['label' => 'Llangollen', 'lat' => 52.97, 'lng' => -3.17],
    ];

    protected function townAtDistance(float $metres): EateryTown
    {
        $county = $this->create(EateryCounty::class, ['slug' => 'denbighshire']);

        return $this->create(EateryTown::class, ['town' => 'Llangollen', 'slug' => 'llangollen', 'county_id' => $county->id])
            ->setRelation('county', $county)
            ->setAttribute('distance', $metres);
    }

    #[Test]
    public function itReturnsTheNearestTownForEachPointAfterTheStart(): void
    {
        $this->expectAction(FindNearestTownAction::class, [52.97, -3.17], return: $this->townAtDistance(1000));

        $this->assertSame(
            [null, ['name' => 'Llangollen', 'link' => '/wheretoeat/denbighshire/llangollen']],
            $this->callAction(GetTripTownsAction::class, $this->points),
        );
    }

    #[Test]
    public function itIncludesATownExactlyFiveMilesFromThePoint(): void
    {
        $this->expectAction(FindNearestTownAction::class, return: $this->townAtDistance(8046.72));

        $this->assertSame('Llangollen', $this->callAction(GetTripTownsAction::class, $this->points)[1]['name']);
    }

    #[Test]
    public function itReturnsNullForATownMoreThanFiveMilesFromThePoint(): void
    {
        $this->expectAction(FindNearestTownAction::class, return: $this->townAtDistance(8100));

        $this->assertSame([null, null], $this->callAction(GetTripTownsAction::class, $this->points));
    }

    #[Test]
    public function itReturnsNullWhenThereIsNoNearestTown(): void
    {
        $this->expectAction(FindNearestTownAction::class, then: fn ($mock) => $mock->andReturnNull());

        $this->assertSame([null, null], $this->callAction(GetTripTownsAction::class, $this->points));
    }
}
