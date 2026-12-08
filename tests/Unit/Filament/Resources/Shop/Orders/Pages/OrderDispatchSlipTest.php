<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Orders\Pages;

use App\Actions\Shop\MarkOrdersAsPrintedAction;
use App\Filament\Resources\Shop\Orders\Pages\OrderDispatchSlip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OrderDispatchSlipTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheWarningAndPrintButton(): void
    {
        $page = Livewire::test(OrderDispatchSlip::class, ['ids' => 'all'])
            ->assertSee('Order Dispatch Slip')
            ->assertSee('Print');

        $this->assertStringContainsString(
            'Do NOT use any normal print methods, use the big button below to print the dispatch slips!! Do NOT press print until the red box below disappears!!',
            Str::squish(strip_tags($page->html())),
        );
    }

    #[Test]
    public function theFrameShowsThePdfForTheGivenOrders(): void
    {
        Livewire::test(OrderDispatchSlip::class, ['ids' => '1,2'])
            ->assertSeeHtml('id="iFramePdf"')
            ->assertSeeHtml(e(route('filament.admin.shop.dispatch-slip.pdf', ['ids' => '1,2'])));
    }

    #[Test]
    public function aResendSlipPassesTheQuantitiesToThePdf(): void
    {
        Livewire::withQueryParams(['resend' => 'true', 'options' => '{"5":1}'])
            ->test(OrderDispatchSlip::class, ['ids' => '1'])
            ->assertSeeHtml(e(route('filament.admin.shop.dispatch-slip.pdf', ['ids' => '1', 'resend' => 'true', 'options' => '{"5":1}'])));
    }

    #[Test]
    public function printingMarksTheOrdersAsPrinted(): void
    {
        $this->expectAction(MarkOrdersAsPrintedAction::class, ['1,2']);

        Livewire::test(OrderDispatchSlip::class, ['ids' => '1,2'])->call('print');
    }
}
