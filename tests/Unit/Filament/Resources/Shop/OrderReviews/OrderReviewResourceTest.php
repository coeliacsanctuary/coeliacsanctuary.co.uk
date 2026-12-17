<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderReviews;

use App\Filament\Resources\Shop\OrderReviews\OrderReviewResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderReviewResourceTest extends TestCase
{
    #[Test]
    public function itRegistersTheListPageOnly(): void
    {
        $this->assertSame(['index'], array_keys(OrderReviewResource::getPages()));
    }

    #[Test]
    public function itCannotCreateReviews(): void
    {
        $this->assertFalse(OrderReviewResource::canCreate());
    }
}
