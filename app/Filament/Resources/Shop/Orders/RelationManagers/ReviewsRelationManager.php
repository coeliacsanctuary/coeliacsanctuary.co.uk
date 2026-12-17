<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use Filament\Resources\RelationManagers\RelationManager;
use Override;

class ReviewsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'reviews';

    #[Override]
    protected static ?string $relatedResource = OrderReviewResource::class;

    #[Override]
    protected static ?string $title = 'Review';

    public function isReadOnly(): bool
    {
        return true;
    }
}
