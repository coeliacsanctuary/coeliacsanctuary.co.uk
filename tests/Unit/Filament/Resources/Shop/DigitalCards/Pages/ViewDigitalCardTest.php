<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Pages;

use App\Filament\Resources\Shop\DigitalCards\Pages\ViewDigitalCard;
use App\Filament\Resources\Shop\DigitalCards\Widgets\DigitalCardSalesStats;
use App\Models\Shop\ShopDigitalCard;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Bus;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewDigitalCardTest extends TestCase
{
    protected ShopDigitalCard $card;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        Bus::fake();

        $this->actingAs($this->create(User::class));

        $this->card = $this->build(ShopDigitalCard::class)->notLive()->create(['title' => 'Spanish Travel Card', 'language' => 'Spanish']);
    }

    #[Test]
    public function itShowsTheCardEvenWhenItIsNotLive(): void
    {
        $this->viewPage()
            ->assertOk()
            ->assertSee('Spanish Travel Card')
            ->assertSee('Spanish')
            ->assertSee('Shared');
    }

    #[Test]
    public function itShowsTheDetailsThenTheCardContent(): void
    {
        $this->card->update([
            'card_title' => 'Tarjeta Sin Gluten',
            'card_intro' => 'Tengo enfermedad celíaca.',
            'cant_eat_items' => 'Trigo, cebada',
            'can_eat_items' => 'Arroz, patatas',
            'card_thank_you' => 'Gracias por ayudarme.',
        ]);

        $this->viewPage()->assertSeeInOrder([
            'Details',
            'Spanish Travel Card',
            'Card Content',
            'Tarjeta Sin Gluten',
            'Tengo enfermedad celíaca.',
            'Trigo, cebada',
            'Arroz, patatas',
            'Gracias por ayudarme.',
        ])->assertSeeLivewire(DigitalCardSalesStats::class);
    }

    #[Test]
    public function itHasThePushToWalletPassesAndEditActions(): void
    {
        $this->viewPage()
            ->assertActionVisible('pushToWalletPasses')
            ->assertActionVisible('edit');
    }

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewDigitalCard::class, ['record' => $this->card->getRouteKey()]);
    }
}
