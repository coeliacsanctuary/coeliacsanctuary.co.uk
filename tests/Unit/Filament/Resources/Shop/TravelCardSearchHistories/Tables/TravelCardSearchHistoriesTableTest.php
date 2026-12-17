<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\TravelCardSearchHistories\Tables;

use App\Filament\Resources\Shop\TravelCardSearchHistories\Pages\ListTravelCardSearchHistories;
use App\Models\Shop\TravelCardSearchTermHistory;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TravelCardSearchHistoriesTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itShowsTheMostRecentlySearchedTermsFirst(): void
    {
        $oldest = $this->create(TravelCardSearchTermHistory::class, ['term' => 'Spain', 'updated_at' => Carbon::parse('2026-01-01')]);
        $newest = $this->create(TravelCardSearchTermHistory::class, ['term' => 'France', 'updated_at' => Carbon::parse('2026-03-01')]);
        $middle = $this->create(TravelCardSearchTermHistory::class, ['term' => 'Italy', 'updated_at' => Carbon::parse('2026-02-01')]);

        Livewire::test(ListTravelCardSearchHistories::class)
            ->assertCanSeeTableRecords([$newest, $middle, $oldest], inOrder: true);
    }

    #[Test]
    public function itCanBeSearchedByTerm(): void
    {
        $spain = $this->create(TravelCardSearchTermHistory::class, ['term' => 'Spain']);
        $france = $this->create(TravelCardSearchTermHistory::class, ['term' => 'France']);

        Livewire::test(ListTravelCardSearchHistories::class)
            ->searchTable('Spa')
            ->assertCanSeeTableRecords([$spain])
            ->assertCanNotSeeTableRecords([$france]);
    }
}
