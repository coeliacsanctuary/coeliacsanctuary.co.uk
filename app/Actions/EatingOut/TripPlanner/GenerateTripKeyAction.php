<?php

declare(strict_types=1);

namespace App\Actions\EatingOut\TripPlanner;

use Random\Randomizer;

class GenerateTripKeyAction
{
    public function handle(): string
    {
        return new Randomizer()->getBytesFromString('23456789BCDFGHJKMNPQRSTVWXYZ', 8);
    }
}
