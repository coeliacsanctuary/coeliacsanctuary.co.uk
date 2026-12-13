<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Models\Shop\ShopCustomer;
use App\Models\Shop\ShopOrder;
use App\Models\Shop\ShopOrderItem;
use App\Notifications\Shop\OrderResentNotification;
use Illuminate\Support\Collection;

class ResendOrderAction
{
    /** @param Collection<int, int> $overrides */
    public function handle(ShopOrder $order, Collection $overrides): void
    {
        $order->items
            ->filter(fn (ShopOrderItem $item): bool => $overrides->has($item->id) && $overrides->get($item->id) > 0)
            ->each(function (ShopOrderItem $item) use ($overrides): void {
                $item->variant()->decrement('quantity', (int) $overrides->get($item->id));
            });

        /** @var ShopCustomer $customer */
        $customer = $order->customer;

        $customer->notify(new OrderResentNotification($order, $overrides));
    }
}
