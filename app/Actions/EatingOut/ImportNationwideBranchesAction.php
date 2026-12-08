<?php

declare(strict_types=1);

namespace App\Actions\EatingOut;

use App\Models\EatingOut\EateryArea;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use App\Models\EatingOut\NationwideBranch;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Sleep;

class ImportNationwideBranchesAction
{
    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array{total: int, rejected: int, processed: int, added: int, failed: int, errors: array<string, string>}
     */
    public function handle(Collection $items): array
    {
        $ids = [];
        $added = 0;
        $processed = 0;
        $errors = [];

        $items
            ->reject(fn (array $item): mixed => $item['error'])
            ->each(function (array $item) use (&$added, &$processed, &$errors, &$ids): void {
                $processed++;

                try {
                    if (data_get($item, 'county.id') === 'NEW') {
                        $county = EateryCounty::query()->withoutGlobalScopes()
                            ->firstOrCreate([
                                'county' => data_get($item, 'county.name'),
                                'country_id' => data_get($item, 'country.id'),
                            ]);

                        data_set($item, 'county.id', $county->id);
                    }

                    if (data_get($item, 'town.id') === 'NEW') {
                        $town = EateryTown::query()->withoutGlobalScopes()
                            ->firstOrCreate([
                                'town' => data_get($item, 'town.name'),
                                'county_id' => data_get($item, 'county.id'),
                            ]);

                        data_set($item, 'town.id', $town->id);
                    }

                    if (data_get($item, 'area.id') === 'NEW') {
                        $area = EateryArea::query()->withoutGlobalScopes()
                            ->firstOrCreate([
                                'area' => data_get($item, 'area.name'),
                                'town_id' => data_get($item, 'town.id'),
                            ]);

                        data_set($item, 'area.id', $area->id);
                    }

                    $row = NationwideBranch::query()->create([
                        'wheretoeat_id' => data_get($item, 'wheretoeat_id'),
                        'name' => data_get($item, 'name'),
                        'country_id' => data_get($item, 'country.id'),
                        'county_id' => data_get($item, 'county.id'),
                        'town_id' => data_get($item, 'town.id'),
                        'area_id' => data_get($item, 'area.id'),
                        'address' => data_get($item, 'address.formatted'),
                        'lat' => data_get($item, 'lat'),
                        'lng' => data_get($item, 'lng'),
                        'live' => data_get($item, 'live'),
                    ]);

                    $ids[] = $row->id;

                    $added++;
                } catch (Exception $exception) {
                    $errors[data_get($item, 'name')] = $exception->getMessage();
                }
            });

        Sleep::for(1)->second();

        NationwideBranch::query()
            ->whereIn('id', $ids)
            ->lazy()
            ->each(function (NationwideBranch $branch): void {
                $branch->slug = $branch->generateSlug(true);
                $branch->saveQuietly();
            });

        return [
            'total' => $items->count(),
            'rejected' => $items->count() - $processed,
            'processed' => $processed,
            'added' => $added,
            'failed' => count($errors),
            'errors' => $errors,
        ];
    }
}
