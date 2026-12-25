<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use App\Jobs\OpenGraphImages\CreateEatingOutOpenGraphImageJob;
use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use Database\Seeders\EateryScaffoldingSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RedirectLegacyEatingOutUrlsMiddlewareTest extends TestCase
{
    protected EateryCounty $county;

    protected EateryTown $town;

    protected Eatery $eatery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EateryScaffoldingSeeder::class);

        Bus::fake(CreateEatingOutOpenGraphImageJob::class);

        $this->county = EateryCounty::query()->withoutGlobalScopes()->first();
        $this->town = EateryTown::query()->withoutGlobalScopes()->first();
        $this->eatery = $this->create(Eatery::class);
    }

    #[Test]
    public function itDoesNotRedirectWhenTheCurrentSlugsAreUsed(): void
    {
        $this->get(route('eating-out.county', ['county' => $this->county->slug]))->assertOk();
    }

    #[Test]
    public function itRedirectsACountyInADifferentCase(): void
    {
        $this->get(route('eating-out.county', ['county' => Str::ucfirst($this->county->slug)]))
            ->assertMovedPermanently()
            ->assertRedirect($this->county->link());
    }

    #[Test]
    public function itRedirectsALegacyCountyName(): void
    {
        $this->county->update(['legacy' => 'Yorkshire (South)']);

        $this->get(route('eating-out.county', ['county' => 'Yorkshire (South)']))
            ->assertMovedPermanently()
            ->assertRedirect($this->county->link());
    }

    #[Test]
    public function itRedirectsALegacyTownName(): void
    {
        $this->town->update(['legacy' => "Shepherd's Bush"]);

        $this->get(route('eating-out.town', ['county' => $this->county->slug, 'town' => "Shepherd's Bush"]))
            ->assertMovedPermanently()
            ->assertRedirect($this->town->link());
    }

    #[Test]
    public function itRedirectsALegacyCountyNameOnAnEateryPageAndKeepsTheEatery(): void
    {
        $this->county->update(['legacy' => 'Yorkshire (South)']);

        $this->get(route('eating-out.show', [
            'county' => 'Yorkshire (South)',
            'town' => $this->town->slug,
            'eatery' => $this->eatery->slug,
        ]))
            ->assertMovedPermanently()
            ->assertRedirect($this->eatery->link());
    }

    #[Test]
    public function itRedirectsLondonTownsToTheLondonBoroughPage(): void
    {
        $london = $this->create(EateryCounty::class, ['county' => 'London', 'slug' => 'london']);
        $borough = $this->create(EateryTown::class, ['county_id' => $london->id]);

        $this->build(Eatery::class)
            ->create([
                'town_id' => $borough->id,
                'county_id' => $london->id,
            ]);

        $this->get(route('eating-out.town', ['county' => 'London', 'town' => $borough->slug]))
            ->assertMovedPermanently()
            ->assertRedirectToRoute('eating-out.london.borough', ['borough' => $borough->slug]);
    }
}
