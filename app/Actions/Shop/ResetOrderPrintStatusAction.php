<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Enums\Shop\OrderState;
use App\Models\Shop\ShopOrder;

class ResetOrderPrintStatusAction
{
    public function handle(): void
    {
        ShopOrder::query()
            ->where('state_id', OrderState::READY)
            ->update(['state_id' => OrderState::PAID]);
    }
}
