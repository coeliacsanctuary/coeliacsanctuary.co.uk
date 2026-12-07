<?php

declare(strict_types=1);

namespace App\Models\Shop;

use App\Builders\Shop\ShopSourceBuilder;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[UseEloquentBuilder(ShopSourceBuilder::class)]
class ShopSource extends Model
{
    /** @return BelongsToMany<ShopOrder, $this> */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(ShopOrder::class, 'shop_order_sources', 'source_id', 'order_id')->withTimestamps();
    }
}
