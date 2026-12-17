<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Popups\Pages;

use App\Filament\Resources\MainSite\Popups\PopupResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditPopup extends BaseEditRecord
{
    #[Override]
    protected static string $resource = PopupResource::class;
}
