<?php

declare(strict_types=1);

namespace App\Actions\Redirects;

use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class HandleRedirectResponseAction
{
    public function handle(Redirect $redirect, string $path): RedirectResponse
    {
        $redirect->increment('hits');

        return redirect($this->destination($redirect, $path), $redirect->status);
    }

    protected function destination(Redirect $redirect, string $path): string
    {
        if ( ! Str::contains($redirect->to, '*')) {
            return $redirect->to;
        }

        $pattern = Str::of($redirect->from)->replace('*', '(.+)')->wrap('#', '#i')->toString();

        preg_match($pattern, Str::start(mb_trim($path, '/'), '/'), $matches);

        return Str::replaceArray('*', array_slice($matches, 1), $redirect->to);
    }
}
