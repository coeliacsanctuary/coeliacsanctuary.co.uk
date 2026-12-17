<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Announcements\Pages;

use App\Filament\Resources\MainSite\Announcements\AnnouncementResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditAnnouncement extends BaseEditRecord
{
    #[Override]
    protected static string $resource = AnnouncementResource::class;
}
