<?php

declare(strict_types=1);

namespace App\Filament\Resources\MainSite\Recipes\RelationManagers;

use App\Filament\Resources\MainSite\Comments\CommentResource;
use Filament\Resources\RelationManagers\RelationManager;
use Override;

class CommentsRelationManager extends RelationManager
{
    #[Override]
    protected static string $relationship = 'comments';

    #[Override]
    protected static ?string $relatedResource = CommentResource::class;
}
