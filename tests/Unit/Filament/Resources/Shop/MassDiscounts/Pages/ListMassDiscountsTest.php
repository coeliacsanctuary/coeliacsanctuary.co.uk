<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\MassDiscounts\Pages;

use App\Filament\Resources\Shop\MassDiscounts\Pages\ListMassDiscounts;
use App\Models\Shop\ShopMassDiscount;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListMassDiscountsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itListsTheNewestMassDiscountsFirst(): void
    {
        $older = $this->create(ShopMassDiscount::class);
        $newer = $this->create(ShopMassDiscount::class);

        Livewire::test(ListMassDiscounts::class)->assertCanSeeTableRecords([$newer, $older], inOrder: true);
    }

    #[Test]
    public function itCanEditAMassDiscountThatHasNotStarted(): void
    {
        $massDiscount = $this->create(ShopMassDiscount::class, ['start_at' => now()->addDay()]);

        Livewire::test(ListMassDiscounts::class)->assertActionVisible(TestAction::make('edit')->table($massDiscount));
    }

    #[Test]
    public function itCannotEditAMassDiscountThatHasStarted(): void
    {
        $massDiscount = $this->create(ShopMassDiscount::class, ['start_at' => now()->subMinute()]);

        Livewire::test(ListMassDiscounts::class)->assertActionHidden(TestAction::make('edit')->table($massDiscount));
    }
}
