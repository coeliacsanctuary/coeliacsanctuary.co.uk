<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Search\Search;
use App\Models\SearchHistory;
use Override;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\SearchHistory>
 */
class SearchHistoryFactory extends Factory
{
    #[Override]
    protected $model = SearchHistory::class;

    public function definition(): array
    {
        return [
            'search_id' => Factory::factoryForModel(Search::class),
            'lat' => null,
            'lng' => null,
        ];
    }
}
