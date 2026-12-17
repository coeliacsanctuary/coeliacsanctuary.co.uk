<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Pages;

use App\Actions\Shop\MarkOrdersAsPrintedAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use Filament\Resources\Pages\Page;
use Illuminate\Http\Request;
use Livewire\Attributes\Locked;
use Override;

class OrderDispatchSlip extends Page
{
    #[Override]
    protected static string $resource = OrderResource::class;

    #[Override]
    protected static ?string $title = 'Order Dispatch Slip';

    #[Override]
    protected string $view = 'filament.pages.order-dispatch-slip';

    #[Locked]
    public string $ids = 'all';

    #[Locked]
    public bool $resend = false;

    #[Locked]
    public ?string $options = null;

    public function mount(Request $request, string $ids = 'all'): void
    {
        $this->ids = $ids;
        $this->resend = $request->boolean('resend');
        $this->options = $request->filled('options') ? $request->string('options')->toString() : null;
    }

    public function pdfUrl(): string
    {
        return route('filament.admin.shop.dispatch-slip.pdf', array_filter([
            'ids' => $this->ids,
            'resend' => $this->resend && $this->options ? 'true' : null,
            'options' => $this->resend ? $this->options : null,
        ]));
    }

    public function print(MarkOrdersAsPrintedAction $markOrdersAsPrintedAction): void
    {
        $markOrdersAsPrintedAction->handle($this->ids);

        $this->js(<<<'JS'
            const frame = document.getElementById('iFramePdf');
            frame.focus();
            frame.contentWindow.print();
        JS);
    }
}
