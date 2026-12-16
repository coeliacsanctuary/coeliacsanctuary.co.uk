<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Blogs\Widgets;

use Override;

class PageViewsChart extends BlogMetricChart
{
    #[Override]
    protected ?string $heading = 'Views';

    protected function column(): string
    {
        return 'page_views';
    }
}
