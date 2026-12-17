<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use Filament\Tables\Columns\Column;
use Override;

class DispatchSlipColumn extends Column
{
    #[Override]
    protected string $view = 'filament.tables.columns.dispatch-slip-column';

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('');

        $this->disabledClick();
    }
}
