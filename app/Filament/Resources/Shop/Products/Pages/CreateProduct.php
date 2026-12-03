<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProduct;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        /** @var ShopProduct $product */
        $product = $this->getRecord();

        ProductResource::syncToGoogleMerchant($product);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('view');
    }
}
