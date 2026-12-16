<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Comments\Pages;

use App\Filament\Resources\MainSite\Comments\CommentResource;
use Filament\Resources\Pages\ListRecords;
use Override;

class ListComments extends ListRecords
{
    #[Override]
    protected static string $resource = CommentResource::class;
}
