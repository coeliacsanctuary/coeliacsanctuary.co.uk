<?php

declare(strict_types=1);

namespace App\ResourceCollections\Blogs;

use App\Resources\Blogs\BlogDetailCardViewResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class BlogListCollection extends ResourceCollection
{
    #[Override]
    public $collects = BlogDetailCardViewResource::class;
}
