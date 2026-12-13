<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderSources\Widgets;

use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Filament\Resources\Shop\OrderSources\Widgets\OtherAnswersWidget;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopSource;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OtherAnswersWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsOrdersWithATypedOtherAnswer(): void
    {
        $order = $this->orderFrom('Other (Tiktok )');

        Livewire::test(OtherAnswersWidget::class)
            ->assertCanSeeTableRecords([$order])
            ->assertTableColumnStateSet('answer', 'Tiktok', $order);
    }

    #[Test]
    public function itListsOrdersFromThePlainOtherSourceWithNoAnswer(): void
    {
        $order = $this->orderFrom('Other');

        Livewire::test(OtherAnswersWidget::class)
            ->assertCanSeeTableRecords([$order])
            ->assertTableColumnStateSet('answer', '-', $order);
    }

    #[Test]
    public function itShowsTheTypedAnswerWhenAnOrderHasOtherAlongsideOtherSources(): void
    {
        $order = $this->orderFrom('Other (Coeliac UK)');

        $this->create(ShopSource::class, ['source' => 'facebook'])->orders()->attach($order);

        Livewire::test(OtherAnswersWidget::class)->assertTableColumnStateSet('answer', 'Coeliac UK', $order);
    }

    #[Test]
    public function itDoesNotListOrdersWithoutAnOtherAnswer(): void
    {
        $order = $this->orderFrom('facebook');

        Livewire::test(OtherAnswersWidget::class)->assertCanNotSeeTableRecords([$order]);
    }

    #[Test]
    public function itLinksEachRowToTheOrder(): void
    {
        $order = $this->orderFrom('Other (Tiktok)');

        $this->assertSame(
            OrderResource::getUrl('view', ['record' => $order]),
            Livewire::test(OtherAnswersWidget::class)->instance()->getTable()->getRecordUrl($order)
        );
    }

    protected function orderFrom(string $source): ShopOrder
    {
        $order = $this->build(ShopOrder::class)->asCompleted()->create();

        $this->create(ShopSource::class, ['source' => $source])->orders()->attach($order);

        return $order;
    }
}
