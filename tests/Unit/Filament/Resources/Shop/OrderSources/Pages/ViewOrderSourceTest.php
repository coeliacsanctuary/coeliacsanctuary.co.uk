<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderSources\Pages;

use App\Filament\Resources\Shop\OrderSources\Pages\ViewOrderSource;
use App\Filament\Resources\Shop\OrderSources\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\Shop\OrderSources\Widgets\OtherAnswersWidget;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopSource;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewOrderSourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheSourceAndItsOrdersCount(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'facebook']);

        $source->orders()->attach($this->build(ShopOrder::class)->asCompleted()->count(2)->create());

        $this->viewPage($source)
            ->assertSchemaStateSet(['source' => 'facebook', 'orders_count' => 2]);
    }

    #[Test]
    public function itCountsOtherAnswersOnTheOtherSource(): void
    {
        $other = $this->create(ShopSource::class, ['source' => 'Other']);
        $tiktok = $this->create(ShopSource::class, ['source' => 'Other (Tiktok)']);

        $tiktok->orders()->attach($this->build(ShopOrder::class)->asCompleted()->create());

        $this->viewPage($other)->assertSchemaStateSet(['orders_count' => 1]);
    }

    #[Test]
    public function itShowsTheOrdersForANormalSource(): void
    {
        $this->viewPage($this->create(ShopSource::class, ['source' => 'facebook']))
            ->assertSeeLivewire(OrdersRelationManager::class)
            ->assertDontSeeLivewire(OtherAnswersWidget::class);
    }

    #[Test]
    public function itShowsTheOtherAnswersInsteadOfTheOrdersForTheOtherSource(): void
    {
        $this->viewPage($this->create(ShopSource::class, ['source' => 'Other']))
            ->assertSeeLivewire(OtherAnswersWidget::class)
            ->assertDontSeeLivewire(OrdersRelationManager::class);
    }

    protected function viewPage(ShopSource $source): Testable
    {
        return Livewire::test(ViewOrderSource::class, ['record' => $source->getRouteKey()]);
    }
}
