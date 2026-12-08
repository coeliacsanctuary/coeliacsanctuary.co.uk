<?php

declare(strict_types=1);

namespace Tests\Unit\Builders\Shop;

use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopPayment;
use App\Models\Shop\ShopSource;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShopSourceBuilderTest extends TestCase
{
    #[Test]
    public function itExcludesOtherAnswersFromTheQuery(): void
    {
        $this->assertStringContainsString(
            "`source` not like 'Other (%'",
            ShopSource::query()->withoutOtherAnswers()->toRawSql(),
        );
    }

    #[Test]
    public function itCountsTheOrdersForEachSource(): void
    {
        $facebook = $this->create(ShopSource::class, ['source' => 'facebook']);
        $google = $this->create(ShopSource::class, ['source' => 'google']);

        $this->attachOrders($facebook, 2);
        $this->attachOrders($google, 1);

        $this->assertSame(2, $this->ordersCountFor($facebook));
        $this->assertSame(1, $this->ordersCountFor($google));
    }

    #[Test]
    public function itCountsOtherAnswersAgainstTheOtherSource(): void
    {
        $other = $this->create(ShopSource::class, ['source' => 'Other']);
        $tiktok = $this->create(ShopSource::class, ['source' => 'Other (Tiktok)']);
        $usedBefore = $this->create(ShopSource::class, ['source' => 'Other (Used before)']);

        $this->attachOrders($other, 1);
        $this->attachOrders($tiktok, 2);
        $this->attachOrders($usedBefore, 1);

        $this->assertSame(4, $this->ordersCountFor($other));
        $this->assertSame(2, $this->ordersCountFor($tiktok));
    }

    #[Test]
    public function itOnlyCountsOrdersPaidOnOrAfterTheFromDate(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'facebook']);

        $this->attachOrders($source, 1, Carbon::parse('2026-03-01 00:00:00'));
        $this->attachOrders($source, 1, Carbon::parse('2026-02-28 23:59:59'));

        $this->assertSame(1, $this->ordersCountFor($source, from: Carbon::parse('2026-03-01 15:00:00')));
    }

    #[Test]
    public function itOnlyCountsOrdersPaidOnOrBeforeTheUntilDate(): void
    {
        $source = $this->create(ShopSource::class, ['source' => 'facebook']);

        $this->attachOrders($source, 1, Carbon::parse('2026-03-31 23:59:59'));
        $this->attachOrders($source, 1, Carbon::parse('2026-04-01 00:00:00'));

        $this->assertSame(1, $this->ordersCountFor($source, until: Carbon::parse('2026-03-31 09:00:00')));
    }

    #[Test]
    public function itAppliesTheDatesToOtherAnswersToo(): void
    {
        $other = $this->create(ShopSource::class, ['source' => 'Other']);
        $tiktok = $this->create(ShopSource::class, ['source' => 'Other (Tiktok)']);

        $this->attachOrders($tiktok, 1, Carbon::parse('2026-03-15'));
        $this->attachOrders($tiktok, 1, Carbon::parse('2026-05-15'));

        $this->assertSame(1, $this->ordersCountFor($other, Carbon::parse('2026-03-01'), Carbon::parse('2026-03-31')));
    }

    protected function attachOrders(ShopSource $source, int $count, ?Carbon $paidAt = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            $order = $this->build(ShopOrder::class)->asCompleted()->create();

            $this->build(ShopPayment::class)->forOrder($order)->create(['created_at' => $paidAt ?? now()]);

            $source->orders()->attach($order);
        }
    }

    protected function ordersCountFor(ShopSource $source, ?Carbon $from = null, ?Carbon $until = null): int
    {
        /** @var ShopSource $result */
        $result = ShopSource::query()->withOrdersCount($from, $until)->findOrFail($source->id);

        return (int) $result->orders_count;
    }
}
