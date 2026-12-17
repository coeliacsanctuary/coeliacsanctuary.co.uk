<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\Orders\Pages;

use App\Filament\Resources\Shop\Orders\Actions\RefundOrderAction;
use App\Filament\Resources\Shop\Orders\Actions\ResendOrderAction;
use App\Filament\Resources\Shop\Orders\Actions\ShipOrderAction;
use App\Filament\Resources\Shop\Orders\OrderResource;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Livewire\Attributes\On;
use Override;

class ViewOrder extends ViewRecord
{
    #[Override]
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                RefundOrderAction::make(),
                ShipOrderAction::make(),
                ResendOrderAction::make(),
            ])
                ->label('Actions')
                ->button(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getInfolistContentComponent(),
        ]);
    }

    #[On('orders-updated')]
    public function refreshOrder(): void
    {
        $this->getRecord()->refresh();
    }
}
