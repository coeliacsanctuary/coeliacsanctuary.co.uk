<?php

declare(strict_types=1);

namespace App\Nova\Actions\EatingOut;

use App\Models\EatingOut\EateryAlert;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use Override;

/**
 * @codeCoverageIgnore
 */
class IgnoreEateryAlertForSixMonths extends Action
{
    #[Override]
    public $name = 'Ignore for 6 Months';

    #[Override]
    public $withoutActionEvents = true;

    public function handle(ActionFields $fields, Collection $models): void
    {
        $models->each(function (EateryAlert $model): void {
            if ($model->ignored) {
                return;
            }

            $model->loadMissing('eatery');

            $model->update(['ignored' => true]);

            $model->eatery->check()->updateOrCreate(
                ['wheretoeat_id' => $model->eatery->id],
                ['website_check_disabled_until' => now()->addMonths(6)],
            );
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
