<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Recipes\Widgets;

use Override;

class CollectionCardViewsChart extends RecipeMetricChart
{
    #[Override]
    protected ?string $heading = 'Collection Card Views';

    protected function column(): string
    {
        return 'collection_card_views';
    }
}
