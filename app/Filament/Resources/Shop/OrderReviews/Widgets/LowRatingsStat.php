<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use App\Filament\Widgets\FilteredStatWidget;
use App\Models\Shop\ShopOrderReviewItem;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LowRatingsStat extends FilteredStatWidget
{
    protected function stat(): Stat
    {
        return $this->countStat(
            'Low Ratings',
            fn (CarbonInterface $from, CarbonInterface $to): int => ShopOrderReviewItem::query()
                ->where('rating', '<=', 3)
                ->whereBetween('created_at', [$from, $to])
                ->count(),
        )->url(OrderReviewResource::getUrl('index', ['filters' => ['low_rating' => ['isActive' => true]]]));
    }
}
