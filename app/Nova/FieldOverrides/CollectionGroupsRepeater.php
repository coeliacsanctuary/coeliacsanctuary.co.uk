<?php

declare(strict_types=1);

namespace App\Nova\FieldOverrides;

use Override;

class CollectionGroupsRepeater extends Repeater
{
    /** @var string */
    #[Override]
    public $component = 'collection-groups';
}
