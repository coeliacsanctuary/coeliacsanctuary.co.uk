<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Widgets\FilteredStatWidget;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewInvitation;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReviewResponseRateStat extends FilteredStatWidget
{
    protected function stat(): Stat
    {
        $from = now()->subDays($this->days());

        $reviews = ShopOrderReview::query()->whereBetween('created_at', [$from, now()])->count();
        $invitations = ShopOrderReviewInvitation::query()->whereBetween('sent_at', [$from, now()])->count();

        $rate = $invitations > 0 ? round(($reviews / $invitations) * 100, 2) : 0;

        return Stat::make('Response Rate', "{$rate}%")
            ->icon(Heroicon::OutlinedChartBar)
            ->description(number_format($reviews) . ' of ' . number_format($invitations) . ' invitations');
    }
}
