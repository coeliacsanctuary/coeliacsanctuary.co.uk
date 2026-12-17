<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\EateryReports\Pages;

use App\Filament\Resources\EatingOut\EateryReports\EateryReportResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListEateryReports extends ListRecords
{
    #[Override]
    protected static string $resource = EateryReportResource::class;
}
