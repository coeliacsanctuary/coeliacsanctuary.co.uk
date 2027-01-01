<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Middleware;

use App\Actions\Redirects\CheckForRouteRedirectAction;
use App\Actions\Redirects\HandleRedirectResponseAction;
use App\Jobs\OpenGraphImages\CreateEatingOutOpenGraphImageJob;
use App\Models\Blogs\Blog;
use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use App\Models\Redirect;
use Database\Seeders\EateryScaffoldingSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AddRouteModelBindingFallbacksMiddlewareTest extends TestCase
{
    #[Test]
    public function itDoesntApplyTheMissingActionToARouteThatAlreadyHasMissing(): void
    {
        $controllerHit = false;
        $missingHit = false;

        Route::get('/test/blog/{blog}', function (Blog $blog) use (&$controllerHit): void {
            $controllerHit = true;
        })->middleware('web')->missing(function ($request, $exception) use (&$missingHit): void {
            $missingHit = true;

            throw $exception;
        });

        $blog = $this->create(Blog::class, [
            'live' => false,
        ]);

        $this->mock(CheckForRouteRedirectAction::class)->shouldNotReceive('handle');

        $this->get('/test/blog/' . $blog->slug)->assertNotFound();

        $this->assertFalse($controllerHit);
        $this->assertTrue($missingHit);
    }

    #[Test]
    public function itCallsTheCheckForRouteRedirectActionWhenARouteModelBindingCantBeFound(): void
    {
        $blog = $this->create(Blog::class, [
            'live' => false,
        ]);

        $this->mock(CheckForRouteRedirectAction::class)
            ->shouldReceive('handle')
            ->withArgs(function ($argPath) use ($blog): true {
                $this->assertEquals("blog/{$blog->slug}", $argPath);

                return true;
            })
            ->andReturnNull()
            ->once();

        $this->get(route('blog.show', $blog));
    }

    #[Test]
    public function ifCheckForRouteRedirectActionReturnsARedirectInstanceItCalsTheHandleRedirectResponseAction(): void
    {
        $blog = $this->create(Blog::class, [
            'live' => false,
        ]);

        $redirect = $this->create(Redirect::class, [
            'to' => '/blog',
            'status' => Response::HTTP_TEMPORARY_REDIRECT,
            'hits' => 5,
        ]);

        $this->mock(CheckForRouteRedirectAction::class)
            ->shouldReceive('handle')
            ->withArgs(function ($argPath) use ($blog): true {
                $this->assertEquals("blog/{$blog->slug}", $argPath);

                return true;
            })
            ->andReturn($redirect)
            ->once();

        $this->mock(HandleRedirectResponseAction::class)
            ->shouldReceive('handle')
            ->withArgs(function ($redirectArg, $pathArg) use ($redirect, $blog): true {
                $this->assertTrue($redirect->is($redirectArg));
                $this->assertSame("blog/{$blog->slug}", $pathArg);

                return true;
            })
            ->once();

        $this->get(route('blog.show', $blog));
    }

    #[Test]
    public function ifCheckForRouteRedirectActionReturnsNullItThrowsTheBubbledUpException(): void
    {
        $blog = $this->create(Blog::class, [
            'live' => false,
        ]);

        $this->mock(CheckForRouteRedirectAction::class)
            ->shouldReceive('handle')
            ->withArgs(function ($argPath) use ($blog): true {
                $this->assertEquals("blog/{$blog->slug}", $argPath);

                return true;
            })
            ->andReturnNull()
            ->once();

        $this->withoutExceptionHandling();
        $this->expectException(ModelNotFoundException::class);

        $this->get(route('blog.show', $blog));
    }

    #[Test]
    public function itRedirectsEveryEateryInAMovedTownWithASingleWildcardRedirect(): void
    {
        [$oldCounty, $town, $eateries] = $this->moveTownToAnotherCounty();

        $this->createEateryWildcardRedirect($oldCounty, $town);

        foreach ($eateries as $eatery) {
            $this->get($this->oldEateryUrl($oldCounty, $town, $eatery))
                ->assertPermanentRedirect()
                ->assertRedirect($eatery->link());

            $this->get($eatery->link())->assertOk();
        }
    }

    #[Test]
    public function itRedirectsTheTownAndItsEateriesToTheirOwnPagesWhenBothHaveRedirects(): void
    {
        [$oldCounty, $town, $eateries] = $this->moveTownToAnotherCounty();

        $this->create(Redirect::class, [
            'from' => $this->oldTownPath($oldCounty, $town) . '$',
            'to' => $town->link(),
        ]);

        $this->createEateryWildcardRedirect($oldCounty, $town);

        $this->get($this->oldTownPath($oldCounty, $town))
            ->assertPermanentRedirect()
            ->assertRedirect($town->link());

        $this->get($this->oldEateryUrl($oldCounty, $town, $eateries->first()))
            ->assertPermanentRedirect()
            ->assertRedirect($eateries->first()->link());
    }

    #[Test]
    public function itReturnsNotFoundForAnEateryInAMovedTownWithoutARedirect(): void
    {
        [$oldCounty, $town, $eateries] = $this->moveTownToAnotherCounty();

        $this->get($this->oldEateryUrl($oldCounty, $town, $eateries->first()))->assertNotFound();
    }

    /** @return array{EateryCounty, EateryTown, Collection<int, Eatery>} */
    protected function moveTownToAnotherCounty(): array
    {
        $this->seed(EateryScaffoldingSeeder::class);

        Bus::fake(CreateEatingOutOpenGraphImageJob::class);

        $oldCounty = EateryCounty::query()->withoutGlobalScopes()->firstOrFail();
        $newCounty = $this->create(EateryCounty::class);

        $this->create(Eatery::class, ['county_id' => $oldCounty->id]);

        $town = $this->create(EateryTown::class, ['county_id' => $oldCounty->id]);

        $eateries = $this->build(Eatery::class)->count(2)->create([
            'county_id' => $oldCounty->id,
            'town_id' => $town->id,
        ]);

        $town->update(['county_id' => $newCounty->id]);
        $eateries->each->update(['county_id' => $newCounty->id]);

        return [$oldCounty, $town->refresh(), $eateries->fresh()];
    }

    protected function createEateryWildcardRedirect(EateryCounty $oldCounty, EateryTown $town): void
    {
        $this->create(Redirect::class, [
            'from' => $this->oldTownPath($oldCounty, $town) . '/*',
            'to' => $town->link() . '/*',
        ]);
    }

    protected function oldTownPath(EateryCounty $oldCounty, EateryTown $town): string
    {
        return route('eating-out.town', ['county' => $oldCounty->slug, 'town' => $town->slug], false);
    }

    protected function oldEateryUrl(EateryCounty $oldCounty, EateryTown $town, Eatery $eatery): string
    {
        return route('eating-out.show', [
            'county' => $oldCounty->slug,
            'town' => $town->slug,
            'eatery' => $eatery->slug,
        ]);
    }
}
