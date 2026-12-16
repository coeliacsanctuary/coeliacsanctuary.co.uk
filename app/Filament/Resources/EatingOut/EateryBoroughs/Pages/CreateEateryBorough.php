<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryBoroughs\Pages;

use App\Filament\Resources\EatingOut\EateryBoroughs\EateryBoroughResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateEateryBorough extends CreateRecord
{
    #[Override]
    protected static string $resource = EateryBoroughResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [
            ...$data,
            'county_id' => EateryBoroughResource::londonId(),
            'legacy' => '',
        ];
    }
}
