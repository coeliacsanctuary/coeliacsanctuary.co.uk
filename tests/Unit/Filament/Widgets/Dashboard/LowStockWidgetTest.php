<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\LowStockWidget;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class LowStockWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
    }

    #[Test]
    public function variantsUnderTwoWeeksOfCoverAreRedAndUnderFourAreAmber(): void
    {
        $red = $this->variant('Red', 10);
        $amber = $this->variant('Amber', 20);
        $fine = $this->variant('Fine', 100);

        foreach ([$red, $amber, $fine] as $variant) {
            $this->sell($variant, 30, '2026-12-01 10:00:00');
        }

        $rows = $this->rows();

        $this->assertSame(['Red', 'Amber'], $rows->pluck('title')->all());
        $this->assertSame(['danger', 'warning'], $rows->pluck('colour')->all());
        $this->assertSame([7.0, 7.0], $rows->pluck('perWeek')->all());
        $this->assertSame([1.4, 2.9], $rows->pluck('weeksLeft')->all());
    }

    #[Test]
    public function theSameMonthLastYearIsUsedWhenItWasBusier(): void
    {
        $variant = $this->variant('Spanish', 20);

        $this->sell($variant, 2, '2026-12-01 10:00:00');
        $this->sell($variant, 60, '2025-12-20 10:00:00');

        $this->assertSame(['danger'], $this->rows()->pluck('colour')->all());
    }

    #[Test]
    public function variantsThatHaveNotSoldAreNeverFlagged(): void
    {
        $this->variant('Swahili', 1);

        $this->assertTrue($this->rows()->isEmpty());
    }

    #[Test]
    public function unpaidOrdersDoNotCountTowardsThePace(): void
    {
        $variant = $this->variant('Basket only', 5);

        $order = $this->build(ShopOrder::class)->asBasket()->create(['created_at' => '2026-12-01 10:00:00']);

        $this->build(ShopOrderItem::class)->inOrder($order)->inProduct($variant->product)->inVariant($variant)->createQuietly(['quantity' => 50]);

        $this->assertTrue($this->rows()->isEmpty());
    }

    #[Test]
    public function theFullSetIsExcluded(): void
    {
        $product = $this->create(ShopProduct::class, ['id' => 22, 'title' => 'Full Set']);
        $variant = $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['title' => '', 'quantity' => 1]);

        $this->sell($variant, 10, '2026-12-01 10:00:00');

        $this->assertTrue($this->rows()->isEmpty());
    }

    #[Test]
    public function itSaysStockIsFineWhenNothingIsLow(): void
    {
        Livewire::test(LowStockWidget::class)->assertSee('Stock is fine');
    }

    protected function variant(string $title, int $quantity): ShopProductVariant
    {
        $product = $this->create(ShopProduct::class, ['title' => $title]);

        return $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['title' => '', 'quantity' => $quantity]);
    }

    protected function sell(ShopProductVariant $variant, int $quantity, string $at): void
    {
        $order = $this->build(ShopOrder::class)->asPaid()->create(['created_at' => $at]);

        $this->build(ShopOrderItem::class)
            ->inOrder($order)
            ->inProduct($variant->product)
            ->inVariant($variant)
            ->createQuietly(['quantity' => $quantity]);
    }

    /** @return Collection<int, array{title: string, quantity: int, perWeek: float, weeksLeft: float, colour: string, url: string}> */
    protected function rows(): Collection
    {
        $widget = Livewire::test(LowStockWidget::class)->instance();

        return new ReflectionMethod($widget, 'lowStockVariants')->invoke($widget);
    }
}
