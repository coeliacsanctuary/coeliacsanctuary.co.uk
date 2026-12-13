<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryTrips;

use App\Filament\Resources\EatingOut\EateryTrips\EateryTripResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EateryTripResourceTest extends TestCase
{
    #[Test]
    public function itCannotCreateTrips(): void
    {
        $this->assertFalse(EateryTripResource::canCreate());
    }

    #[Test]
    public function itRegistersTheListPageOnly(): void
    {
        $this->assertSame(['index'], array_keys(EateryTripResource::getPages()));
    }
}
