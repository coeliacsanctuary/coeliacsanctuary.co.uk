<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Recipes\Widgets;

use Override;

class DetailCardViewsChart extends RecipeMetricChart
{
    #[Override]
    protected ?string $heading = 'Detail Card Views';

    protected function column(): string
    {
        return 'detail_card_views';
    }
}
