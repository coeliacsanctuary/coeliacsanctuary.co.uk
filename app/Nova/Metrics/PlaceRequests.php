<?php

declare(strict_types=1);

namespace App\Nova\Metrics;

use SaintSystems\Nova\LinkableMetrics\LinkableValueResult;
use App\Models\EatingOut\EateryRecommendation;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use SaintSystems\Nova\LinkableMetrics\LinkableValue;
use Override;

class PlaceRequests extends Value
{
    use LinkableValue;

    #[Override]
    public $icon = 'document-add';

    public function calculate(NovaRequest $request): LinkableValueResult
    {
        return $this->result(
            EateryRecommendation::query()
                ->withoutGlobalScopes()
                ->whereNot('email', 'alisondwheatley@gmail.com')
                ->where('completed', false)
                ->where('ignored', false)
                ->count()
        );
    }

    public function name()
    {
        return 'New Place Requests';
    }
}
