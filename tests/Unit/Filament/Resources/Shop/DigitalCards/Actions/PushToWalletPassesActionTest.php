<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\DigitalCards\Actions;

use App\Actions\Shop\MyTravelCards\SyncAppleWalletPassesForDigitalCardAction;
use App\Actions\Shop\MyTravelCards\SyncGoogleWalletClassAction;
use App\Filament\Resources\Shop\DigitalCards\Pages\ListDigitalCards;
use App\Filament\Resources\Shop\DigitalCards\Pages\ViewDigitalCard;
use App\Models\Shop\ShopDigitalCard;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PushToWalletPassesActionTest extends TestCase
{
    protected ShopDigitalCard $card;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        Bus::fake();

        $this->card = $this->create(ShopDigitalCard::class);
    }

    #[Test]
    public function itConfirmsBeforeRunning(): void
    {
        $this->viewPage()->assertActionExists(
            'pushToWalletPasses',
            fn (Action $action): bool => $action->isConfirmationRequired() && $action->getModalSubmitActionLabel() === 'Push to passes',
        );
    }

    #[Test]
    public function itQueuesTheAppleAndGoogleWalletSyncsForTheCard(): void
    {
        $this->viewPage()->callAction('pushToWalletPasses')->assertNotified('Wallet passes are queued to be updated');

        Bus::assertDispatchedTimes(CallQueuedClosure::class, 2);

        $this->expectAction(SyncAppleWalletPassesForDigitalCardAction::class, [fn (ShopDigitalCard $card): bool => $card->is($this->card)]);
        $this->expectAction(SyncGoogleWalletClassAction::class, [fn (ShopDigitalCard $card): bool => $card->is($this->card)]);

        Bus::dispatched(CallQueuedClosure::class)->each(fn (CallQueuedClosure $job) => app()->call($job->handle(...)));
    }

    #[Test]
    public function itQueuesTheSyncsForEachSelectedCardInBulk(): void
    {
        $second = $this->create(ShopDigitalCard::class);

        Livewire::test(ListDigitalCards::class)
            ->selectTableRecords([$this->card, $second])
            ->callAction(TestAction::make('pushToWalletPasses')->table()->bulk())
            ->assertNotified('Wallet passes are queued to be updated');

        Bus::assertDispatchedTimes(CallQueuedClosure::class, 4);
    }

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewDigitalCard::class, ['record' => $this->card->getRouteKey()]);
    }
}
