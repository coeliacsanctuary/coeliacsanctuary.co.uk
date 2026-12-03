<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalOrderPanelAccessTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->order = $this->build(ShopOrder::class)->asPaid()->create(['is_digital_only' => true]);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(DigitalOrderResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheDigitalOrderList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DigitalOrderResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenADigitalOrder(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(DigitalOrderResource::getUrl('view', ['record' => $this->order]))
            ->assertOk();
    }
}
