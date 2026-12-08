<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DiscountCodes\Pages;

use App\Filament\Resources\Shop\DiscountCodes\Pages\ViewDiscountCode;
use App\Filament\Resources\Shop\DiscountCodes\RelationManagers\ClaimsRelationManager;
use App\Models\Shop\ShopDiscountCode;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewDiscountCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itOffersAnEditAction(): void
    {
        $this->viewPage()->assertActionExists(TestAction::make(EditAction::class));
    }

    #[Test]
    public function itShowsTheClaims(): void
    {
        $this->viewPage()->assertSeeLivewire(ClaimsRelationManager::class);
    }

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewDiscountCode::class, ['record' => $this->create(ShopDiscountCode::class)->getRouteKey()]);
    }
}
