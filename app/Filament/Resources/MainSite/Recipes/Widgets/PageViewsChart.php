<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Recipes\Widgets;

use Override;

class PageViewsChart extends RecipeMetricChart
{
    #[Override]
    protected ?string $heading = 'Views';

    protected function column(): string
    {
        return 'page_views';
    }
}
