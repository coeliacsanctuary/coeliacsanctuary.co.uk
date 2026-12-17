<?php

declare(strict_types=1);

namespace App\Filament\Resources\EatingOut\Eateries\RelationManagers;

use App\Filament\Resources\EatingOut\EateryReports\EateryReportResource;
use Filament\Resources\RelationManagers\RelationManager;
use Override;

class ReportsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'reports';

    #[Override]
    protected static ?string $relatedResource = EateryReportResource::class;

    #[Override]
    protected static ?string $title = 'Reports';

    public function isReadOnly(): bool
    {
        return false;
    }
}
