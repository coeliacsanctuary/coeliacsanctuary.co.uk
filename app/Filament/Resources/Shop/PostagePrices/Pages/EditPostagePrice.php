<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\PostagePrices\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\PostagePrices\PostagePriceResource;
use App\Jobs\Shop\SyncShippingToGoogleMerchantJob;
use Override;

class EditPostagePrice extends BaseEditRecord
{
    #[Override]
    protected static string $resource = PostagePriceResource::class;

    protected function afterSave(): void
    {
        if ( ! config('google-merchant.enabled')) {
            return;
        }

        SyncShippingToGoogleMerchantJob::dispatch();
    }

    protected function getRedirectUrl(): ?string
    {
        if ($this->shouldReturnToEditPageAfterSaving) {
            return parent::getRedirectUrl();
        }

        return $this->getResourceUrl('view');
    }
}
