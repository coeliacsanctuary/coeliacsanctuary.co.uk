<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Shop;

use App\Actions\Shop\CreateTravelCardFullSetAction;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopProduct;
use App\Models\Shop\ShopProductVariant;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class CreateTravelCardFullSetActionTest extends TestCase
{
    protected ShopProductVariant $fullSet;

    protected ShopProductVariant $spanish;

    protected ShopProductVariant $french;

    protected function setUp(): void
    {
        parent::setUp();

        $category = $this->create(ShopCategory::class, ['id' => 1]);

        $this->fullSet = $this->card($category, 'Full Set', 5, id: 22);
        $this->spanish = $this->card($category, 'Spanish', 10);
        $this->french = $this->card($category, 'French', 10);
    }

    #[Test]
    public function itMovesStockFromEachCardIntoTheFullSet(): void
    {
        $this->callAction(CreateTravelCardFullSetAction::class, 3);

        $this->assertSame(8, $this->fullSet->refresh()->quantity);
        $this->assertSame(7, $this->spanish->refresh()->quantity);
        $this->assertSame(7, $this->french->refresh()->quantity);
    }

    #[Test]
    public function itDoesNotTouchCardsOutsideTheCategory(): void
    {
        $other = $this->create(ShopProductVariant::class, ['quantity' => 10]);

        $this->callAction(CreateTravelCardFullSetAction::class, 3);

        $this->assertSame(10, $other->refresh()->quantity);
    }

    #[Test]
    public function itThrowsAndChangesNothingWhenACardDoesNotHaveEnoughStock(): void
    {
        $this->french->update(['quantity' => 2]);

        try {
            $this->callAction(CreateTravelCardFullSetAction::class, 3);

            $this->fail('Expected an exception');
        } catch (RuntimeException $runtimeException) {
            $this->assertStringContainsString('does not have enough quantity to create 3 full sets.', $runtimeException->getMessage());
        }

        $this->assertSame(5, $this->fullSet->refresh()->quantity);
        $this->assertSame(10, $this->spanish->refresh()->quantity);
        $this->assertSame(2, $this->french->refresh()->quantity);
    }

    #[Test]
    public function itSaysASingleFullSetInTheMessage(): void
    {
        $this->french->update(['quantity' => 0]);

        $this->expectExceptionMessage('does not have enough quantity to create a full set.');

        $this->callAction(CreateTravelCardFullSetAction::class, 1);
    }

    protected function card(ShopCategory $category, string $title, int $quantity, ?int $id = null): ShopProductVariant
    {
        $product = $this->build(ShopProduct::class)
            ->inCategory($category)
            ->create(array_filter(['id' => $id, 'title' => $title]));

        return $this->build(ShopProductVariant::class)->belongsToProduct($product)->create(['quantity' => $quantity]);
    }
}
