<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Pages;

use App\Filament\Resources\Shop\DiscountCodes\DiscountCodeResource;
use App\Filament\Resources\Shop\DiscountCodes\Pages\EditDiscountCode;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditDiscountCodeTest extends TestCase
{
    protected ShopDiscountCode $discountCode;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->travelTo(Carbon::parse('2030-06-01 10:00:00'));

        $this->actingAs($this->create(User::class));

        $this->discountCode = $this->create(ShopDiscountCode::class, [
            'name' => 'Summer Sale',
            'start_at' => '2030-06-10 00:00:00',
            'end_at' => '2030-06-17 23:59:59',
        ]);
    }

    #[Test]
    public function itUpdatesTheDiscountCode(): void
    {
        $this->editPage()
            ->fillForm(['name' => 'Big Summer Sale'])
            ->call('save')
            ->assertNotified()
            ->assertHasNoFormErrors();

        $this->assertSame('Big Summer Sale', $this->discountCode->refresh()->name);
    }

    #[Test]
    public function itDoesNotShowTheRelationManagers(): void
    {
        $this->assertSame([], $this->editPage()->instance()->getRelationManagers());
    }

    #[Test]
    public function itRedirectsToTheDiscountCodePage(): void
    {
        $this->editPage()->call('save')->assertRedirect(DiscountCodeResource::getUrl('view', ['record' => $this->discountCode]));
    }

    protected function editPage(): Testable
    {
        return Livewire::test(EditDiscountCode::class, ['record' => $this->discountCode->getRouteKey()]);
    }
}
