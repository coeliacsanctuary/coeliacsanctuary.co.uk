<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\DiscountCodes\RelationManagers\ClaimsRelationManager;
use App\Models\Shop\ShopDiscountCode;
use App\Models\Shop\ShopDiscountCodesUsed;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DiscountCodeResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itIsForShopDiscountCodes(): void
    {
        $this->assertSame(ShopDiscountCode::class, DiscountCodeResource::getModel());
    }

    #[Test]
    public function itIsLabelledAsADiscountCode(): void
    {
        $this->assertSame('Discount Code', DiscountCodeResource::getModelLabel());
    }

    #[Test]
    public function itTitlesRecordsByTheirName(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class, ['name' => 'Christmas Sale']);

        $this->assertSame('Christmas Sale', DiscountCodeResource::getRecordTitle($discountCode));
    }

    #[Test]
    public function itCountsHowManyTimesEachCodeHasBeenClaimed(): void
    {
        $discountCode = $this->create(ShopDiscountCode::class);

        $this->build(ShopDiscountCodesUsed::class)->forDiscountCode($discountCode)->count(2)->create();

        /** @var ShopDiscountCode $result */
        $result = DiscountCodeResource::getEloquentQuery()->findOrFail($discountCode->id);

        $this->assertSame(2, $result->used_count);
    }

    #[Test]
    public function itRegistersTheClaimsRelationManager(): void
    {
        $this->assertSame([ClaimsRelationManager::class], DiscountCodeResource::getRelations());
    }

    #[Test]
    public function itRegistersTheListCreateViewAndEditPages(): void
    {
        $this->assertSame(['index', 'create', 'view', 'edit'], array_keys(DiscountCodeResource::getPages()));
    }
}
