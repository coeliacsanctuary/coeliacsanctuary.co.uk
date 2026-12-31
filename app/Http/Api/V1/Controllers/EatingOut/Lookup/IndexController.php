<?php

declare(strict_types=1);

namespace App\Http\Api\V1\Controllers\EatingOut\Lookup;

use App\Actions\EatingOut\AutocompleteLocationAction;
use App\Http\Api\V1\Requests\EatingOut\LookupRequest;

class IndexController
{
    public function __invoke(LookupRequest $request, AutocompleteLocationAction $autocompleteLocationAction): array
    {
        return [
            'data' => $autocompleteLocationAction->handle(
                $request->string('term')->toString(),
                $request->string('sessionToken')->toString(),
            ),
        ];
    }
}
