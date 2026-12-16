<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Products\Pages;

use App\Filament\Resources\Shop\Products\ProductResource;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use Filament\Resources\Pages\CreateRecord;
use Livewire\Attributes\Url;
use Override;

class CreateProduct extends CreateRecord
{
    #[Override]
    protected static string $resource = ProductResource::class;

    #[Url]
    public ?int $category = null;

    protected function fillForm(): void
    {
        parent::fillForm();

        if ($this->category === null) {
            return;
        }

        $this->data['categories'] = [ShopCategory::query()->withoutGlobalScopes()->findOrFail($this->category)->id];
    }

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
