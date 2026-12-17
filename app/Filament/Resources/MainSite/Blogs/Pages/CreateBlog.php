<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Blogs\Pages;

use App\Filament\Resources\MainSite\Blogs\BlogResource;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateBlog extends CreateRecord
{
    #[Override]
    protected static string $resource = BlogResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return BlogResource::mutateForSave($data);
    }
}
