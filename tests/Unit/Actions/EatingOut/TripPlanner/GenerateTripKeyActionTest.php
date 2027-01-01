<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\EatingOut\TripPlanner;

use App\Actions\EatingOut\TripPlanner\GenerateTripKeyAction;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GenerateTripKeyActionTest extends TestCase
{
    #[Test]
    public function itGeneratesEightCharacterKeysWithoutVowelsOrLookalikes(): void
    {
        for ($i = 0; $i < 500; $i++) {
            $this->assertMatchesRegularExpression('/^[2-9BCDFGHJKMNPQRSTVWXYZ]{8}$/', $this->callAction(GenerateTripKeyAction::class));
        }
    }

    #[Test]
    public function itGeneratesADifferentKeyEachTime(): void
    {
        $this->assertNotSame($this->callAction(GenerateTripKeyAction::class), $this->callAction(GenerateTripKeyAction::class));
    }
}
