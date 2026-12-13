<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\RelationManagers;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use Filament\Resources\RelationManagers\RelationManager;

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    protected static ?string $relatedResource = OrderReviewResource::class;

    protected static ?string $title = 'Review';

    public function isReadOnly(): bool
    {
        return true;
    }
}
