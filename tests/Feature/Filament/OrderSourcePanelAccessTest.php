<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use App\Models\Shop\ShopSource;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderSourcePanelAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(OrderSourceResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheOrderSourceList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(OrderSourceResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanViewAnOrderSource(): void
    {
        $source = $this->create(ShopSource::class);

        $this->actingAs($this->create(User::class))
            ->get(OrderSourceResource::getUrl('view', ['record' => $source]))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanViewTheOtherOrderSource(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'Other']);

        $this->actingAs($this->create(User::class))
            ->get(OrderSourceResource::getUrl('view', ['record' => $source]))
            ->assertOk();
    }
}
