<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\Baskets\BasketResource;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPostageCountry;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BasketPanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->build(ShopOrder::class)->asBasket()->create([
            'postage_country_id' => $this->create(ShopPostageCountry::class)->id,
        ]);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(BasketResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheBasketList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(BasketResource::getUrl('index'))
            ->assertOk();
    }
}
