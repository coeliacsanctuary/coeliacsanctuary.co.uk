<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Contact;

use PHPUnit\Framework\Attributes\Test;
use App\Events\ContactFormSubmittedEvent;
use Illuminate\Support\Facades\Event;
use Lunaweb\RecaptchaV3\Facades\RecaptchaV3;
use Spatie\Honeypot\EncryptedTime;
use Tests\RequestFactories\ContactRequestFactory;
use Tests\TestCase;

class StoreControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('coeliac.recaptcha_enabled', true);

        RecaptchaV3::shouldReceive('verify')->andReturn(1.0)->byDefault();
    }

    #[Test]
    public function itErrorsWithAnInvalidName(): void
    {
        $this->post(route('contact.store'), ContactRequestFactory::new(['name' => null])->create())
            ->assertSessionHasErrors('name');

        $this->post(route('contact.store'), ContactRequestFactory::new(['name' => 123])->create())
            ->assertSessionHasErrors('name');

        $this->post(route('contact.store'), ContactRequestFactory::new(['name' => true])->create())
            ->assertSessionHasErrors('name');
    }

    #[Test]
    public function itErrorsWithAnInvalidEmail(): void
    {
        $this->post(route('contact.store'), ContactRequestFactory::new(['email' => null])->create())
            ->assertSessionHasErrors('email');

        $this->post(route('contact.store'), ContactRequestFactory::new(['email' => 123])->create())
            ->assertSessionHasErrors('email');

        $this->post(route('contact.store'), ContactRequestFactory::new(['email' => true])->create())
            ->assertSessionHasErrors('email');

        $this->post(route('contact.store'), ContactRequestFactory::new(['email' => 'foo'])->create())
            ->assertSessionHasErrors('email');
    }

    #[Test]
    public function itErrorsWithAnInvalidSubject(): void
    {
        $this->post(route('contact.store'), ContactRequestFactory::new(['subject' => null])->create())
            ->assertSessionHasErrors('subject');

        $this->post(route('contact.store'), ContactRequestFactory::new(['subject' => 123])->create())
            ->assertSessionHasErrors('subject');

        $this->post(route('contact.store'), ContactRequestFactory::new(['subject' => true])->create())
            ->assertSessionHasErrors('subject');
    }

    #[Test]
    public function itErrorsWithAnInvalidMessage(): void
    {
        $this->post(route('contact.store'), ContactRequestFactory::new(['message' => null])->create())
            ->assertSessionHasErrors('message');

        $this->post(route('contact.store'), ContactRequestFactory::new(['message' => 123])->create())
            ->assertSessionHasErrors('message');

        $this->post(route('contact.store'), ContactRequestFactory::new(['message' => true])->create())
            ->assertSessionHasErrors('message');
    }

    #[Test]
    public function itDispatchesTheContactFormSubmittedEvent(): void
    {
        Event::fake();

        $this->post(route('contact.store'), ContactRequestFactory::new()->create())
            ->assertSessionHasNoErrors();

        Event::assertDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itRedirectsBackToTheContactPage(): void
    {
        Event::fake();

        $this
            ->from(route('contact.index'))
            ->post(route('contact.store'), ContactRequestFactory::new()->create())
            ->assertSessionHasNoErrors()
            ->assertRedirectToRoute('contact.index');
    }

    #[Test]
    public function itDispatchesTheEventWhenTheHoneypotIsEmptyAndTheFormWasNotSubmittedTooQuickly(): void
    {
        Event::fake();

        $this->post(route('contact.store'), [
            ...ContactRequestFactory::new()->create(),
            'my_name' => '',
            'valid_from' => EncryptedTime::create(now()->subSecond()),
        ])->assertSessionHasNoErrors();

        Event::assertDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itDoesNotDispatchTheEventWhenTheHoneypotFieldIsFilledIn(): void
    {
        Event::fake();

        $this->post(route('contact.store'), [
            ...ContactRequestFactory::new()->create(),
            'my_name' => 'spam',
            'valid_from' => EncryptedTime::create(now()->subSecond()),
        ])->assertOk();

        Event::assertNotDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itDoesNotDispatchTheEventWhenTheFormIsSubmittedTooQuickly(): void
    {
        Event::fake();

        $this->post(route('contact.store'), [
            ...ContactRequestFactory::new()->create(),
            'my_name' => '',
            'valid_from' => EncryptedTime::create(now()->addSecond()),
        ])->assertOk();

        Event::assertNotDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itErrorsWithoutARecaptchaToken(): void
    {
        Event::fake();

        $this->post(route('contact.store'), ContactRequestFactory::new(['g-recaptcha-response' => null])->create())
            ->assertSessionHasErrors('g-recaptcha-response');

        Event::assertNotDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itErrorsWhenTheRecaptchaScoreIsTooLow(): void
    {
        Event::fake();

        RecaptchaV3::shouldReceive('verify')->once()->andReturn(0.3);

        $this->post(route('contact.store'), ContactRequestFactory::new()->create())
            ->assertSessionHasErrors('g-recaptcha-response');

        Event::assertNotDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itErrorsWhenTheRecaptchaTokenCannotBeVerified(): void
    {
        Event::fake();

        RecaptchaV3::shouldReceive('verify')->once()->andReturn(false);

        $this->post(route('contact.store'), ContactRequestFactory::new()->create())
            ->assertSessionHasErrors('g-recaptcha-response');

        Event::assertNotDispatched(ContactFormSubmittedEvent::class);
    }

    #[Test]
    public function itVerifiesTheRecaptchaTokenAgainstTheContactAction(): void
    {
        Event::fake();

        RecaptchaV3::shouldReceive('verify')->once()->with('foo', 'contact')->andReturn(1.0);

        $this->post(route('contact.store'), ContactRequestFactory::new(['g-recaptcha-response' => 'foo'])->create())
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function itDoesNotNeedARecaptchaTokenWhenRecaptchaIsDisabled(): void
    {
        config()->set('coeliac.recaptcha_enabled', false);

        Event::fake();

        RecaptchaV3::shouldReceive('verify')->never();

        $this->post(route('contact.store'), ContactRequestFactory::new(['g-recaptcha-response' => null])->create())
            ->assertSessionHasNoErrors();

        Event::assertDispatched(ContactFormSubmittedEvent::class);
    }
}
