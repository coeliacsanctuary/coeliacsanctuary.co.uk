<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\MassDiscounts\Pages;

use App\Filament\Resources\Shop\MassDiscounts\Pages\EditMassDiscount;
use App\Models\Shop\ShopMassDiscount;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditMassDiscountTest extends TestCase
{
    protected ShopMassDiscount $massDiscount;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->freezeTime();

        $this->withCategoriesAndProducts(3);

        $this->actingAs($this->create(User::class));

        $this->massDiscount = $this->build(ShopMassDiscount::class)
            ->forCategories([1, 2])
            ->create([
                'title' => 'Summer Sale',
                'percentage' => 20,
                'start_at' => '2030-06-01 09:00:00',
                'end_at' => '2030-06-08 23:59:59',
            ]);
    }

    #[Test]
    public function itTicksTheAssignedCategories(): void
    {
        $this->editPage()->assertSchemaStateSet(['assignedCategories' => ['1', '2']]);
    }

    #[Test]
    public function itUpdatesTheMassDiscount(): void
    {
        $this->editPage()
            ->fillForm(['title' => 'Winter Sale', 'percentage' => 35])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->massDiscount->refresh();

        $this->assertSame('Winter Sale', $this->massDiscount->title);
        $this->assertSame(35, $this->massDiscount->percentage);
    }

    #[Test]
    public function itReplacesTheAssignedCategories(): void
    {
        $this->editPage()
            ->fillForm(['assignedCategories' => [3]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([3], $this->massDiscount->assignedCategories()->pluck('id')->all());
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditMassDiscount::class, ['record' => $this->massDiscount->getRouteKey()]);
    }
}
