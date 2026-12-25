<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;

class RedirectLegacyEatingOutUrlsMiddleware
{
    public function handle(Request $request, Closure $next): mixed
    {
        $route = $request->route();

        if ( ! $request->isMethod('GET') || ! $route instanceof Route) {
            return $next($request);
        }

        $county = $route->parameter('county');
        $town = $route->parameter('town');
        $eatery = $route->parameter('eatery');

        if ( ! $county instanceof EateryCounty) {
            return $next($request);
        }

        if ( ! $this->isLegacyUrl($route, $county, $town)) {
            return $next($request);
        }

        $destination = match (true) {
            $eatery instanceof Eatery => $eatery->link(),
            $town instanceof EateryTown => $town->link(),
            default => $county->link(),
        };

        return redirect($destination, Response::HTTP_MOVED_PERMANENTLY);
    }

    protected function isLegacyUrl(Route $route, EateryCounty $county, mixed $town): bool
    {
        if ($town instanceof EateryTown && $route->originalParameter('town') !== $town->slug) {
            return true;
        }

        if ($route->originalParameter('county') !== $county->slug) {
            return true;
        }

        return $county->slug === 'london';
    }
}
