<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Redirects\Pages;

use App\Filament\Resources\MainSite\Redirects\RedirectResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditRedirect extends BaseEditRecord
{
    #[Override]
    protected static string $resource = RedirectResource::class;
}
