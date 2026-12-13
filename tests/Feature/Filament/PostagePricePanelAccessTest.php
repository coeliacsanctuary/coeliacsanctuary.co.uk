<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use App\Models\Shop\ShopPostagePrice;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PostagePricePanelAccessTest extends TestCase
{
    protected ShopPostagePrice $postagePrice;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(ShopScaffoldingSeeder::class);

        $this->postagePrice = $this->create(ShopPostagePrice::class);
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(PostagePriceResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenThePostagePriceList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(PostagePriceResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenThePostagePricePage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(PostagePriceResource::getUrl('view', ['record' => $this->postagePrice]))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenThePostagePriceEditPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(PostagePriceResource::getUrl('edit', ['record' => $this->postagePrice]))
            ->assertOk();
    }
}
