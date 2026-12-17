<?php

declare(strict_types=1);

namespace App\ResourceCollections\Blogs;

use App\Resources\Blogs\BlogTagResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class BlogTagCollection extends ResourceCollection
{
    #[Override]
    public $collects = BlogTagResource::class;
}
