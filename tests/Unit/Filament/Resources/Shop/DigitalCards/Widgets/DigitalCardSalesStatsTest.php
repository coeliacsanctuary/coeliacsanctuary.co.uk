<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Widgets;

use App\Filament\Resources\Shop\DigitalCards\Widgets\DigitalCardSalesStats;
use App\Models\Shop\ShopDigitalCard;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderDigitalItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DigitalCardSalesStatsTest extends TestCase
{
    #[Test]
    public function itShowsWhatHasSold(): void
    {
        Bus::fake();

        $card = $this->create(ShopDigitalCard::class);

        $recent = $this->build(ShopOrder::class)->asPaid()->create();
        $old = $this->build(ShopOrder::class)->asShipped()->create(['created_at' => Carbon::now()->subMonths(2)]);
        $basket = $this->build(ShopOrder::class)->asBasket()->create();

        $this->build(ShopOrderDigitalItem::class)->inOrder($recent)->forCard($card)->createQuietly();
        $this->build(ShopOrderDigitalItem::class)->inOrder($old)->forCard($card)->count(2)->createQuietly();
        $this->build(ShopOrderDigitalItem::class)->inOrder($basket)->forCard($card)->createQuietly();
        $this->build(ShopOrderDigitalItem::class)->inOrder($recent)->createQuietly();

        Livewire::test(DigitalCardSalesStats::class, ['record' => $card])
            ->assertSeeInOrder(['Total Sold', '3', 'Sold in last month', '1']);
    }
}
