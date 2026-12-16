<?php

declare(strict_types=1);

namespace App\ResourceCollections\Comments;

use App\Resources\Comments\CommentResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class CommentCollection extends ResourceCollection
{
    #[Override]
    public $collects = CommentResource::class;
}
