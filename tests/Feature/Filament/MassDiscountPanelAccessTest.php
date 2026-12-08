<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\MassDiscounts\MassDiscountResource;
use App\Models\Shop\ShopMassDiscount;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MassDiscountPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(MassDiscountResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheMassDiscountList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(MassDiscountResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheMassDiscountCreatePage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(MassDiscountResource::getUrl('create'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanEditAMassDiscountThatHasNotStarted(): void
    {
        $massDiscount = $this->create(ShopMassDiscount::class, ['start_at' => now()->addDay()]);

        $this->actingAs($this->create(User::class))
            ->get(MassDiscountResource::getUrl('edit', ['record' => $massDiscount]))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCannotEditAMassDiscountThatHasStarted(): void
    {
        $massDiscount = $this->create(ShopMassDiscount::class, ['start_at' => now()->subMinute()]);

        $this->actingAs($this->create(User::class))
            ->get(MassDiscountResource::getUrl('edit', ['record' => $massDiscount]))
            ->assertForbidden();
    }
}
