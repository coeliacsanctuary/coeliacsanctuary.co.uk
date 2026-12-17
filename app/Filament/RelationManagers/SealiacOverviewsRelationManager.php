<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Filament\Resources\MainSite\SealiacOverviews\SealiacOverviewResource;
use Filament\Resources\RelationManagers\RelationManager;
use Override;

class SealiacOverviewsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'sealiacOverviews';

    #[Override]
    protected static ?string $relatedResource = SealiacOverviewResource::class;

    #[Override]
    protected static ?string $title = 'Sealiac Overviews';

    public function isReadOnly(): bool
    {
        return false;
    }
}
