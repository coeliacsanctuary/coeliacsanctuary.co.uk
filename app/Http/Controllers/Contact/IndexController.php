<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contact;

use App\Actions\OpenGraphImages\GetOpenGraphImageForRouteAction;
use App\Http\Response\Inertia;
use Inertia\Response;
use Spatie\Honeypot\Honeypot;

class IndexController
{
    public function __invoke(Inertia $inertia, GetOpenGraphImageForRouteAction $getOpenGraphImageForRouteAction, Honeypot $honeypot): Response
    {
        return $inertia
            ->title('Contact Coeliac Sanctuary')
            ->doNotTrack()
            ->metaImage($getOpenGraphImageForRouteAction->handle())
            ->render('Contact', [
                'honeypot' => $honeypot,
                'recaptchaEnabled' => config()->boolean('coeliac.recaptcha_enabled'),
            ]);
    }
}
