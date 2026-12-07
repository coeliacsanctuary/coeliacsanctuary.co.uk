<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\Holidays\Pages;

use App\Filament\Resources\Shop\Holidays\Pages\ListHolidays;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListHolidaysTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itOffersACreateAction(): void
    {
        Livewire::test(ListHolidays::class)->assertActionExists(TestAction::make(CreateAction::class));
    }
}
