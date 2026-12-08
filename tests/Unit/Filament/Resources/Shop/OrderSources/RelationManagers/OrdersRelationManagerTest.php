<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderSources\RelationManagers;

use App\Filament\Resources\Shop\OrderSources\Pages\ViewOrderSource;
use App\Filament\Resources\Shop\OrderSources\RelationManagers\OrdersRelationManager;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopSource;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrdersRelationManagerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsTheSourcesOrdersWithoutLazyLoading(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'facebook']);

        $orders = $this->build(ShopOrder::class)->asPaid()->count(2)->create();

        $orders->each(function (ShopOrder $order) use ($source): void {
            $this->build(ShopPayment::class)->forOrder($order)->create();

            $source->orders()->attach($order);
        });

        Model::preventLazyLoading();

        try {
            Livewire::test(OrdersRelationManager::class, [
                'ownerRecord' => $source,
                'pageClass' => ViewOrderSource::class,
            ])->assertCanSeeTableRecords($orders);
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
