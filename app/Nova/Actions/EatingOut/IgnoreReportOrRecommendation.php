<?php

declare(strict_types=1);

namespace App\Nova\Actions\EatingOut;

use App\Models\EatingOut\EateryAlert;
use App\Models\EatingOut\EateryRecommendation;
use App\Models\EatingOut\EateryReport;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use Override;

/**
 * @codeCoverageIgnore
 */
class IgnoreReportOrRecommendation extends Action
{
    #[Override]
    public $name = 'Ignore';

    #[Override]
    public $withoutActionEvents = true;

    public function handle(ActionFields $fields, Collection $models): void
    {
        $models->each(function (EateryReport|EateryRecommendation|EateryAlert $model): void {
            if ($model->ignored) {
                return;
            }

            $model->update(['ignored' => true]);
        });
    }

    /**
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [];
    }
}
