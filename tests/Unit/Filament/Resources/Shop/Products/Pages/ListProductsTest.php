<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Products\Pages;

use App\Actions\Shop\CreateTravelCardFullSetAction;
use App\Filament\Resources\Shop\Products\Pages\ListProducts;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ListProductsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function createTravelCardFullSetCallsTheActionWithTheQuantity(): void
    {
        $this->expectAction(CreateTravelCardFullSetAction::class, [3]);

        Livewire::test(ListProducts::class)
            ->callAction('createTravelCardFullSet', ['quantity' => 3])
            ->assertHasNoFormErrors()
            ->assertNotified('Travel card full sets created and all stock updated.');
    }

    #[Test]
    public function createTravelCardFullSetShowsWhyItFailed(): void
    {
        $this->mock(CreateTravelCardFullSetAction::class)
            ->shouldReceive('handle')
            ->andThrow(new RuntimeException('Product Spanish does not have enough quantity to create a full set.'));

        Livewire::test(ListProducts::class)
            ->callAction('createTravelCardFullSet', ['quantity' => 1])
            ->assertNotified('Product Spanish does not have enough quantity to create a full set.');
    }

    #[Test]
    public function createTravelCardFullSetNeedsAQuantityOfAtLeastOne(): void
    {
        Livewire::test(ListProducts::class)
            ->callAction('createTravelCardFullSet', ['quantity' => 0])
            ->assertHasFormErrors(['quantity' => 'min']);
    }
}
