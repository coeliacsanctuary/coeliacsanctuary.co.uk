<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Redirects;

use App\Actions\Redirects\HandleRedirectResponseAction;
use App\Models\Redirect;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HandleRedirectResponseActionTest extends TestCase
{
    #[Test]
    public function itIncrementsTheHitsCount(): void
    {
        $redirect = $this->create(Redirect::class, [
            'to' => '/blog',
            'status' => Response::HTTP_TEMPORARY_REDIRECT,
            'hits' => 5,
        ]);

        app(HandleRedirectResponseAction::class)->handle($redirect, $redirect->from);

        $this->assertEquals(6, $redirect->refresh()->hits);
    }

    #[Test]
    public function itReturnsARedirectToTheCorrectUrlWithTheCorrectStatus(): void
    {
        $redirect = $this->create(Redirect::class, [
            'to' => '/blog',
            'status' => Response::HTTP_TEMPORARY_REDIRECT,
        ]);

        $response = app(HandleRedirectResponseAction::class)->handle($redirect, $redirect->from);

        $this->assertStringEndsWith('/blog', $response->getTargetUrl());
        $this->assertEquals(Response::HTTP_TEMPORARY_REDIRECT, $response->status());
    }

    #[Test]
    public function itFillsAWildcardInTheToWithWhatTheFromMatched(): void
    {
        $redirect = $this->create(Redirect::class, [
            'from' => '/old/*',
            'to' => '/new/*',
        ]);

        $response = app(HandleRedirectResponseAction::class)->handle($redirect, 'old/foo-bar');

        $this->assertSame(url('/new/foo-bar'), $response->getTargetUrl());
    }

    #[Test]
    public function itFillsMultipleWildcardsInOrder(): void
    {
        $redirect = $this->create(Redirect::class, [
            'from' => '/old/*/middle/*',
            'to' => '/new/*/centre/*',
        ]);

        $response = app(HandleRedirectResponseAction::class)->handle($redirect, 'old/foo/middle/bar');

        $this->assertSame(url('/new/foo/centre/bar'), $response->getTargetUrl());
    }

    #[Test]
    public function itRedirectsToTheExactToWhenOnlyTheFromHasAWildcard(): void
    {
        $redirect = $this->create(Redirect::class, [
            'from' => '/old/*',
            'to' => '/new',
        ]);

        $response = app(HandleRedirectResponseAction::class)->handle($redirect, 'old/foo-bar');

        $this->assertSame(url('/new'), $response->getTargetUrl());
    }

    #[Test]
    public function itFillsTheWildcardWhenThePathIsInADifferentCase(): void
    {
        $redirect = $this->create(Redirect::class, [
            'from' => '/old/*',
            'to' => '/new/*',
        ]);

        $response = app(HandleRedirectResponseAction::class)->handle($redirect, 'Old/foo-bar');

        $this->assertSame(url('/new/foo-bar'), $response->getTargetUrl());
    }
}
