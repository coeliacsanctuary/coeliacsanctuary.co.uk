<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shop\DigitalOrders\Pages;

use App\Filament\Resources\Shop\DigitalOrders\DigitalOrderResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Override;

class ViewDigitalOrder extends ViewRecord
{
    #[Override]
    protected static string $resource = DigitalOrderResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getInfolistContentComponent(),
        ]);
    }
}
