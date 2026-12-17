<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\MassDiscounts\Pages;

use App\Filament\Resources\Pages\BaseEditRecord;
use App\Filament\Resources\Shop\MassDiscounts\MassDiscountResource;
use Override;

class EditMassDiscount extends BaseEditRecord
{
    #[Override]
    protected static string $resource = MassDiscountResource::class;
}
