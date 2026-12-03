<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Database\Seeders\ShopScaffoldingSeeder;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProductPanelAccessTest extends TestCase
{
    protected ShopProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(ShopScaffoldingSeeder::class);

        $this->product = $this->create(ShopProduct::class);

        $this->build(ShopProductVariant::class)->belongsToProduct($this->product)->create();
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(ProductResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheProductList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(ProductResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheProductPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(ProductResource::getUrl('view', ['record' => $this->product]))
            ->assertOk();
    }
}
