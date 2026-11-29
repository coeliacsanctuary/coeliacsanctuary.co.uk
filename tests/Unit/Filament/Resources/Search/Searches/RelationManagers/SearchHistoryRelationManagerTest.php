<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Search\Searches\RelationManagers;

use App\Filament\Resources\Search\Searches\Pages\ViewSearch;
use App\Filament\Resources\Search\Searches\RelationManagers\SearchHistoryRelationManager;
use App\Models\Search\Search;
use App\Models\SearchHistory;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Geocoder\Facades\Geocoder;
use Tests\TestCase;

class SearchHistoryRelationManagerTest extends TestCase
{
    protected Search $search;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->search = $this->create(Search::class);
    }

    #[Test]
    public function itShowsTheUsersLocationAndGeocodedAddress(): void
    {
        $history = $this->create(SearchHistory::class, ['search_id' => $this->search->id, 'lat' => '53.1', 'lng' => '-2.4']);

        Geocoder::shouldReceive('getAddressForCoordinates')
            ->once()
            ->with('53.1', '-2.4')
            ->andReturn(['formatted_address' => 'Crewe, UK']);

        $this->relationManager()
            ->assertSee('53.1, -2.4')
            ->assertSee('Crewe, UK');
    }

    #[Test]
    public function itShowsUnknownAndDoesNotGeocodeWhenThereIsNoLocation(): void
    {
        $history = $this->create(SearchHistory::class, ['search_id' => $this->search->id]);

        Geocoder::shouldReceive('getAddressForCoordinates')->never();

        $this->relationManager()
            ->assertTableColumnStateSet('lat_lng', 'Unknown', $history)
            ->assertTableColumnStateSet('geocoded_location', null, $history);
    }

    #[Test]
    public function itOnlyShowsTheHistoryForItsOwnTerm(): void
    {
        $own = $this->create(SearchHistory::class, ['search_id' => $this->search->id]);
        $other = $this->create(SearchHistory::class);

        $this->relationManager()
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);
    }

    protected function relationManager(): Testable
    {
        return Livewire::test(SearchHistoryRelationManager::class, [
            'ownerRecord' => $this->search,
            'pageClass' => ViewSearch::class,
        ]);
    }
}
