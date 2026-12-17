<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\Column;
use Override;

class ShippedColumn extends Column
{
    #[Override]
    protected string $view = 'filament.tables.columns.shipped-column';

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Shipped');

        $this->disabledClick();
    }
}
