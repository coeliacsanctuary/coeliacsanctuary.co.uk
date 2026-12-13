<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use SensitiveParameter;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication
{
    use Notifiable;
    use TwoFactorAuthenticatable;

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getAppAuthenticationSecret(): ?string
    {
        if ($this->two_factor_secret === null || $this->two_factor_confirmed_at === null) {
            return null;
        }

        return decrypt($this->two_factor_secret);
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        if ($secret === null) {
            $this->two_factor_secret = null;
            $this->two_factor_recovery_codes = null;
            $this->two_factor_confirmed_at = null;
            $this->save();

            return;
        }

        $this->two_factor_secret = encrypt($secret);
        $this->two_factor_confirmed_at = now();
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
