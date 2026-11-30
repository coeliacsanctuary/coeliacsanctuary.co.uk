<?php

declare(strict_types=1);

namespace Tests\Feature\Filament;

use App\Actions\Shop\RenderDispatchSlipAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use App\Models\Shop\ShopOrder;
use App\Models\User;
use Filament\Facades\Filament;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderPanelAccessTest extends TestCase
{
    protected ShopOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->order = $this->build(ShopOrder::class)->asPaid()->create();
    }

    #[Test]
    public function guestsAreSentToTheLoginPage(): void
    {
        $this->get(OrderResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersCanOpenTheOrderList(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(OrderResource::getUrl('index'))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenAnOrder(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(OrderResource::getUrl('view', ['record' => $this->order]))
            ->assertOk();
    }

    #[Test]
    public function signedInUsersCanOpenTheDispatchSlipPage(): void
    {
        $this->actingAs($this->create(User::class))
            ->get(OrderResource::getUrl('dispatch-slip', ['ids' => 'all']))
            ->assertOk();
    }

    #[Test]
    public function guestsCannotDownloadTheDispatchSlipPdf(): void
    {
        $this->get(route('filament.admin.shop.dispatch-slip.pdf', ['ids' => 'all']))->assertRedirect(Filament::getLoginUrl());
    }

    #[Test]
    public function signedInUsersGetTheDispatchSlipPdfInline(): void
    {
        $this->expectAction(RenderDispatchSlipAction::class, return: '%PDF-fake');

        $this->actingAs($this->create(User::class))
            ->get(route('filament.admin.shop.dispatch-slip.pdf', ['ids' => $this->order->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="slips.pdf"');
    }

    #[Test]
    public function theDispatchSlipPdfPassesTheResendOverridesThrough(): void
    {
        $this->expectAction(RenderDispatchSlipAction::class, [
            fn ($orders, bool $resend, $overrides): bool => $resend && $overrides->all() === [12 => 0, 13 => 2],
        ], return: '%PDF-fake');

        $this->actingAs($this->create(User::class))
            ->get(route('filament.admin.shop.dispatch-slip.pdf', [
                'ids' => $this->order->id,
                'resend' => 'true',
                'options' => json_encode([12 => 0, 13 => 2]),
            ]))
            ->assertOk();
    }
}
