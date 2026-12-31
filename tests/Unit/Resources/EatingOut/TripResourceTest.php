<?php

declare(strict_types=1);

namespace Tests\Unit\Resources\EatingOut;

use App\Models\EatingOut\EateryTrip;
use App\Resources\EatingOut\TripResource;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TripResourceTest extends TestCase
{
    #[Test]
    public function itSerialisesTheTripAndItsRoute(): void
    {
        $trip = $this->create(EateryTrip::class, ['stop_interval' => 90]);

        $this->assertSame([
            'key' => $trip->key,
            'points' => $trip->points,
            'distance' => 2,
            'stopInterval' => 90,
            'route' => [
                'geometry' => '_p~iF~ps|U_ulLnnqC_mqNvxq`@',
                'distance' => 57381.5,
                'duration' => 3222.9,
            ],
        ], new TripResource($trip)->toArray(new Request()));
    }
}
