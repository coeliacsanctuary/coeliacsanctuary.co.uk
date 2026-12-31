<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Api\V1\Controllers\EatingOut\Lookup;

use App\Actions\EatingOut\AutocompleteLocationAction;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\RequestFactories\LookupRequestFactory;
use Tests\TestCase;

class IndexControllerTest extends TestCase
{
    #[Test]
    public function itErrorsWithOutASourceHttpHeader(): void
    {
        $this->postJson(route('api.v1.eating-out.lookup.index'))->assertForbidden();
    }

    #[Test]
    public function itReturnsAValidationErrorWithoutATerm(): void
    {
        $this->dontExpectAction(AutocompleteLocationAction::class);

        $this->makeRequest(['term' => null])->assertJsonValidationErrorFor('term');
    }

    #[Test]
    public function itReturnsAValidationErrorWithoutASessionToken(): void
    {
        $this->dontExpectAction(AutocompleteLocationAction::class);

        $this->makeRequest(['sessionToken' => null])->assertJsonValidationErrorFor('sessionToken');
    }

    #[Test]
    public function itReturnsTheLocationsFromTheAutocompleteAction(): void
    {
        $results = [['id' => 'place-1', 'label' => 'Ennis, Co. Clare, Ireland']];

        $this->expectAction(AutocompleteLocationAction::class, ['ennis', 'session-token'], return: $results);

        $this->makeRequest(['term' => 'ennis', 'sessionToken' => 'session-token'])
            ->assertOk()
            ->assertExactJson(['data' => $results]);
    }

    protected function makeRequest(array $params = [], string $source = 'bar'): TestResponse
    {
        return $this->postJson(
            route('api.v1.eating-out.lookup.index'),
            LookupRequestFactory::new()->create($params),
            ['x-coeliac-source' => $source],
        );
    }
}
