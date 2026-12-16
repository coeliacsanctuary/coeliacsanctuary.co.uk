<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopProduct;
use Override;

class EditProduct extends BaseEditRecord
{
    #[Override]
    protected static string $resource = ProductResource::class;

    protected function afterSave(): void
    {
        /** @var ShopProduct $product */
        $product = $this->getRecord();

        ProductResource::syncToGoogleMerchant($product);
    }

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getRedirectUrl(): ?string
    {
        if ($this->shouldReturnToEditPageAfterSaving) {
            return parent::getRedirectUrl();
        }

        return $this->getResourceUrl('view');
    }
}
