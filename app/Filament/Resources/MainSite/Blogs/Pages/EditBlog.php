<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Blogs\Pages;

use App\Filament\Resources\MainSite\Blogs\BlogResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Override;

class EditBlog extends BaseEditRecord
{
    #[Override]
    protected static string $resource = BlogResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return BlogResource::mutateForSave($data);
    }
}
