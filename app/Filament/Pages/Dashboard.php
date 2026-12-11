<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Widgets\Dashboard\BasketOrdersChart;
use App\Filament\Widgets\Dashboard\EateryReviewsChart;
use App\Filament\Widgets\Dashboard\EaterySearchTermsWidget;
use App\Filament\Widgets\Dashboard\EmailsSentChart;
use App\Filament\Widgets\Dashboard\EngagementStatsRow;
use App\Filament\Widgets\Dashboard\IncomeChart;
use App\Filament\Widgets\Dashboard\LowStockWidget;
use App\Filament\Widgets\Dashboard\PaymentProvidersChart;
use App\Filament\Widgets\Dashboard\ProductSalesChart;
use App\Filament\Widgets\Dashboard\ScheduledContentWidget;
use App\Filament\Widgets\Dashboard\ShopStatsRow;
use App\Filament\Widgets\Dashboard\SiteSearchTermsWidget;
use App\Filament\Widgets\Dashboard\TravelCardSearchTermsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            ScheduledContentWidget::class,
            LowStockWidget::class,
            ShopStatsRow::class,
            EngagementStatsRow::class,
            BasketOrdersChart::class,
            IncomeChart::class,
            PaymentProvidersChart::class,
            ProductSalesChart::class,
            SiteSearchTermsWidget::class,
            EaterySearchTermsWidget::class,
            TravelCardSearchTermsWidget::class,
            EmailsSentChart::class,
            EateryReviewsChart::class,
        ];
    }

    /** @return array<string, int> */
    public function getColumns(): array
    {
        return ['default' => 1, 'lg' => 6];
    }
}
