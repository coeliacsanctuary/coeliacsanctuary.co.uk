<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Contact;

use PHPUnit\Framework\Attributes\Test;
use App\Actions\OpenGraphImages\GetOpenGraphImageForRouteAction;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IndexControllerTest extends TestCase
{
    #[Test]
    public function itLoadsThePageAndRendersTheInertiaView(): void
    {
        $this->get(route('contact.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->component('Contact'))
            ->assertOk();
    }

    #[Test]
    public function itCallsTheGetOpenGraphImageForRouteAction(): void
    {
        $this->expectAction(GetOpenGraphImageForRouteAction::class);

        $this->get(route('contact.index'));
    }

    #[Test]
    public function itPassesTheHoneypotFieldsToThePage(): void
    {
        $this->get(route('contact.index'))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('honeypot.enabled', true)
                ->has('honeypot.nameFieldName')
                ->where('honeypot.validFromFieldName', 'valid_from')
                ->has('honeypot.encryptedValidFrom'));
    }

    #[Test]
    public function itTellsThePageWhetherRecaptchaIsEnabled(): void
    {
        config()->set('coeliac.recaptcha_enabled', true);

        $this->get(route('contact.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('recaptchaEnabled', true));

        config()->set('coeliac.recaptcha_enabled', false);

        $this->get(route('contact.index'))
            ->assertInertia(fn (Assert $page): Assert => $page->where('recaptchaEnabled', false));
    }
}
