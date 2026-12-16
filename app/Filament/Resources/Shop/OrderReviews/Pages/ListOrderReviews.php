<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews\Pages;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use App\Filament\Resources\Shop\OrderReviews\Widgets\LowRatingsStat;
use App\Filament\Resources\Shop\OrderReviews\Widgets\OrderReviewsStat;
use App\Filament\Resources\Shop\OrderReviews\Widgets\ReviewResponseRateStat;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListOrderReviews extends ListRecords
{
    #[Override]
    protected static string $resource = OrderReviewResource::class;

    /** @return array<int, class-string> */
    protected function getHeaderWidgets(): array
    {
        return [
            OrderReviewsStat::class,
            ReviewResponseRateStat::class,
            LowRatingsStat::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int
    {
        return 3;
    }
}
