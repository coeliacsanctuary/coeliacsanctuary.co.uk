<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTest extends TestCase
{
    #[Test]
    public function everyUserCanAccessTheAdminPanel(): void
    {
        Filament::setCurrentPanel('admin');

        $this->assertTrue($this->create(User::class)->canAccessPanel(Filament::getCurrentPanel()));
    }

    #[Test]
    public function itReturnsTheDecryptedFortifySecretWhenTwoFactorIsConfirmed(): void
    {
        $user = $this->create(User::class, [
            'two_factor_secret' => encrypt('ABCDEFGHIJKLMNOP'),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->assertSame('ABCDEFGHIJKLMNOP', $user->getAppAuthenticationSecret());
    }

    #[Test]
    public function itReturnsNoSecretWhenTwoFactorHasNotBeenConfirmed(): void
    {
        $user = $this->create(User::class, [
            'two_factor_secret' => encrypt('ABCDEFGHIJKLMNOP'),
            'two_factor_confirmed_at' => null,
        ]);

        $this->assertNull($user->getAppAuthenticationSecret());
    }

    #[Test]
    public function savingASecretStoresItInFortifysFormatAndConfirmsIt(): void
    {
        $user = $this->create(User::class);

        $user->saveAppAuthenticationSecret('ABCDEFGHIJKLMNOP');

        $user->refresh();

        $this->assertSame('ABCDEFGHIJKLMNOP', decrypt($user->two_factor_secret));
        $this->assertNotNull($user->two_factor_confirmed_at);
    }

    #[Test]
    public function savingANullSecretClearsTwoFactorAuthentication(): void
    {
        $user = $this->create(User::class, [
            'two_factor_secret' => encrypt('ABCDEFGHIJKLMNOP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-one'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $user->saveAppAuthenticationSecret(null);

        $user->refresh();

        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }
}
