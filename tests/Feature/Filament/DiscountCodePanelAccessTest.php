<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodePanelAccessTest extends TestCase
{
    protected ShopDiscountCode $discountCode;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->discountCode = $this->create(ShopDiscountCode::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(DiscountCodeResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheDiscountCodeList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DiscountCodeResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheDiscountCodePage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DiscountCodeResource::getUrl('view', ['record' => $this->discountCode]))
            ->assertOk();
    }
}
