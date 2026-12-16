<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Blogs\Widgets;

use Override;

class DetailCardViewsChart extends BlogMetricChart
{
    #[Override]
    protected ?string $heading = 'Detail Card Views';

    protected function column(): string
    {
        return 'detail_card_views';
    }
}
