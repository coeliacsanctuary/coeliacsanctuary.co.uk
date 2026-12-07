<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\MassDiscounts\Pages;

use App\Filament\Resources\Shop\MassDiscounts\Pages\CreateMassDiscount;
use App\Models\Shop\ShopCategory;
use App\Models\Shop\ShopMassDiscount;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateMassDiscountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->freezeTime();

        $this->withCategoriesAndProducts(3);

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itCreatesTheMassDiscount(): void
    {
        $this->fillMassDiscount()->call('create')->assertHasNoFormErrors();

        $massDiscount = ShopMassDiscount::query()->sole();

        $this->assertSame('Summer Sale', $massDiscount->title);
        $this->assertSame(20, $massDiscount->percentage);
        $this->assertSame('2030-06-01 09:00:00', $massDiscount->start_at->toDateTimeString());
        $this->assertSame('2030-06-08 23:59:59', $massDiscount->end_at->toDateTimeString());
        $this->assertFalse($massDiscount->created);
    }

    #[Test]
    public function itSavesTheTickedCategories(): void
    {
        $this->fillMassDiscount(['assignedCategories' => [1, 3]])->call('create')->assertHasNoFormErrors();

        $this->assertSame([1, 3], ShopMassDiscount::query()->sole()->assignedCategories()->orderBy('id')->pluck('id')->all());
    }

    #[Test]
    public function itOnlyListsCategoriesWithLiveProducts(): void
    {
        $this->create(ShopCategory::class, ['title' => 'Empty Category']);

        Livewire::test(CreateMassDiscount::class)
            ->assertSee('Category 0')
            ->assertDontSee('Empty Category');
    }

    #[Test]
    public function itSetsTheEndDateAWeekAfterTheStartDate(): void
    {
        Livewire::test(CreateMassDiscount::class)
            ->fillForm(['start_at' => '2030-06-01 09:00:00'])
            ->assertSchemaStateSet(['end_at' => '2030-06-08 23:59:59']);
    }

    #[Test]
    public function itRequiresTheFields(): void
    {
        $this->fillMassDiscount([
            'title' => '',
            'percentage' => null,
            'start_at' => null,
            'end_at' => null,
        ])
            ->call('create')
            ->assertHasFormErrors([
                'title' => 'required',
                'percentage' => 'required',
                'start_at' => 'required',
                'end_at' => 'required',
            ]);

        $this->assertDatabaseEmpty(ShopMassDiscount::class);
    }

    #[Test]
    public function itRejectsAPercentageBelowOne(): void
    {
        $this->fillMassDiscount(['percentage' => 0])
            ->call('create')
            ->assertHasFormErrors(['percentage' => 'min']);

        $this->assertDatabaseEmpty(ShopMassDiscount::class);
    }

    #[Test]
    public function itRejectsAPercentageAboveOneHundred(): void
    {
        $this->fillMassDiscount(['percentage' => 101])
            ->call('create')
            ->assertHasFormErrors(['percentage' => 'max']);

        $this->assertDatabaseEmpty(ShopMassDiscount::class);
    }

    #[Test]
    public function itRejectsAStartDateInThePast(): void
    {
        $this->fillMassDiscount(['start_at' => now()->subDay()->toDateTimeString()])
            ->call('create')
            ->assertHasFormErrors(['start_at']);

        $this->assertDatabaseEmpty(ShopMassDiscount::class);
    }

    #[Test]
    public function itRejectsAnEndDateBeforeTheStartDate(): void
    {
        $this->fillMassDiscount(['end_at' => '2030-05-31 09:00:00'])
            ->call('create')
            ->assertHasFormErrors(['end_at']);

        $this->assertDatabaseEmpty(ShopMassDiscount::class);
    }

    /** @param array<string, mixed> $overrides */
    protected function fillMassDiscount(array $overrides = []): Testable
    {
        return Livewire::test(CreateMassDiscount::class)
            ->fillForm(['start_at' => '2030-06-01 09:00:00'])
            ->fillForm([
                'title' => 'Summer Sale',
                'percentage' => 20,
                ...$overrides,
            ]);
    }
}
