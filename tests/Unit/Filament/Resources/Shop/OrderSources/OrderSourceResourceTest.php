<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderSources;

use App\Filament\Resources\Shop\OrderSources\OrderSourceResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderSourceResourceTest extends TestCase
{
    #[Test]
    public function itRegistersTheListAndViewPagesOnly(): void
    {
        $this->assertSame(['index', 'view'], array_keys(OrderSourceResource::getPages()));
    }

    #[Test]
    public function itCannotCreateSources(): void
    {
        $this->assertFalse(OrderSourceResource::canCreate());
    }
}
