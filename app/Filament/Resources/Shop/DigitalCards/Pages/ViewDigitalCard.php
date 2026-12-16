<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalCards\Pages;

use App\Filament\Resources\Shop\DigitalCards\Actions\PushToWalletPassesAction;
use App\Filament\Resources\Shop\DigitalCards\DigitalCardResource;
use App\Filament\Resources\Shop\DigitalCards\Widgets\DigitalCardSalesStats;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Override;

class ViewDigitalCard extends ViewRecord
{
    #[Override]
    protected static string $resource = DigitalCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PushToWalletPassesAction::make(),
            EditAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getInfolistContentComponent(),
            ...$this->getWidgetsSchemaComponents([DigitalCardSalesStats::class]),
            $this->getRelationManagersContentComponent(),
        ]);
    }
}
