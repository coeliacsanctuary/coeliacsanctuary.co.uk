<?php

declare(strict_types=1);

namespace Tests\Unit\Imports;

use App\DataObjects\EatingOut\LatLng;
use App\Imports\WteNationwideImport;
use App\Models\EatingOut\EateryArea;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use App\Services\EatingOut\LocationSearchService;
use Database\Seeders\EateryScaffoldingSeeder;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WteNationwideImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EateryScaffoldingSeeder::class);

        $this->mock(LocationSearchService::class)
            ->expects('getLatLng')
            ->zeroOrMoreTimes()
            ->andReturn(new LatLng(53.1, -2.4));
    }

    #[Test]
    public function itMatchesAnExistingCountryCountyAndTown(): void
    {
        $result = $this->importRow();

        $this->assertFalse($result->get('error'));
        $this->assertEquals(['id' => 1, 'name' => 'England'], $result->get('country'));
        $this->assertEquals(['id' => 1, 'name' => 'Cheshire'], $result->get('county'));
        $this->assertEquals(['id' => 1, 'name' => 'Crewe'], $result->get('town'));
    }

    #[Test]
    public function itMatchesAnExistingArea(): void
    {
        $area = $this->create(EateryArea::class, ['area' => 'Nantwich Road', 'town_id' => 1]);

        $result = $this->importRow(['area' => 'Nantwich Road']);

        $this->assertEquals(['id' => $area->id, 'name' => 'Nantwich Road'], $result->get('area'));
    }

    #[Test]
    public function itSkipsTheAreaWhenOneIsNotGiven(): void
    {
        $result = $this->importRow();

        $this->assertFalse($result->get('error'));
        $this->assertEquals(['id' => null, 'name' => null], $result->get('area'));
    }

    #[Test]
    public function itRetriesTheCountyTownAndAreaWithHyphensReplacedBySpaces(): void
    {
        $county = $this->create(EateryCounty::class, ['county' => 'Tyne and Wear', 'country_id' => 1]);
        $town = $this->create(EateryTown::class, ['town' => 'Newcastle upon Tyne', 'county_id' => $county->id]);
        $area = $this->create(EateryArea::class, ['area' => 'Jesmond Dene', 'town_id' => $town->id]);

        $result = $this->importRow([
            'county' => 'Tyne-and-Wear',
            'town' => 'Newcastle-upon-Tyne',
            'area' => 'Jesmond-Dene',
        ]);

        $this->assertEquals(['id' => $county->id, 'name' => 'Tyne and Wear'], $result->get('county'));
        $this->assertEquals(['id' => $town->id, 'name' => 'Newcastle upon Tyne'], $result->get('town'));
        $this->assertEquals(['id' => $area->id, 'name' => 'Jesmond Dene'], $result->get('area'));
    }

    #[Test]
    public function itMarksANewTownInAnExistingCountyAsNew(): void
    {
        $result = $this->importRow(['town' => 'Nantwich']);

        $this->assertFalse($result->get('error'));
        $this->assertEquals(['id' => 1, 'name' => 'Cheshire'], $result->get('county'));
        $this->assertEquals(['id' => 'NEW', 'name' => 'Nantwich'], $result->get('town'));
    }

    #[Test]
    public function itMarksANewAreaInAnExistingTownAsNew(): void
    {
        $result = $this->importRow(['area' => 'Nantwich Road']);

        $this->assertFalse($result->get('error'));
        $this->assertEquals(['id' => 1, 'name' => 'Crewe'], $result->get('town'));
        $this->assertEquals(['id' => 'NEW', 'name' => 'Nantwich Road'], $result->get('area'));
    }

    #[Test]
    public function itMarksANewCountyTownAndAreaAsNew(): void
    {
        $result = $this->importRow([
            'county' => 'Staffordshire',
            'town' => 'Stoke-on-Trent',
            'area' => 'Hanley',
        ]);

        $this->assertFalse($result->get('error'));
        $this->assertEquals(['id' => 1, 'name' => 'England'], $result->get('country'));
        $this->assertEquals(['id' => 'NEW', 'name' => 'Staffordshire'], $result->get('county'));
        $this->assertEquals(['id' => 'NEW', 'name' => 'Stoke on Trent'], $result->get('town'));
        $this->assertEquals(['id' => 'NEW', 'name' => 'Hanley'], $result->get('area'));
    }

    #[Test]
    public function itFlagsARowWithAnUnknownCountryAsAnError(): void
    {
        $result = $this->importRow(['country' => 'Narnia']);

        $this->assertTrue($result->get('error'));
        $this->assertStringContainsString("Can't find country - Narnia", $result->get('message'));
    }

    #[Test]
    public function itGetsTheLatLngFromTheNameAndAddress(): void
    {
        $this->mock(LocationSearchService::class)
            ->expects('getLatLng')
            ->with('Test Branch, 1 High Street, Crewe, CW1 1AA')
            ->andReturn(new LatLng(52.5, -1.5));

        $result = $this->importRow();

        $this->assertEquals(52.5, $result->get('lat'));
        $this->assertEquals(-1.5, $result->get('lng'));
    }

    #[Test]
    public function itSplitsTheAddressOverLines(): void
    {
        $result = $this->importRow();

        $this->assertEquals([
            'raw' => '1 High Street, Crewe, CW1 1AA',
            'formatted' => "1 High Street\nCrewe\nCW1 1AA",
            'bits' => ['1 High Street', 'Crewe', 'CW1 1AA'],
        ], $result->get('address'));
    }

    #[Test]
    public function itCarriesTheWheretoeatIdAndName(): void
    {
        $result = $this->importRow(['wheretoeat_id' => 123]);

        $this->assertEquals(123, $result->get('wheretoeat_id'));
        $this->assertEquals('Test Branch', $result->get('name'));
    }

    #[Test]
    public function itDefaultsTheBranchToLive(): void
    {
        $this->assertTrue($this->importRow()->get('live'));
    }

    #[Test]
    public function itUsesTheLiveValueWhenOneIsGiven(): void
    {
        $this->assertEquals(0, $this->importRow(['live' => 0])->get('live'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return Collection<int|string, mixed>
     */
    protected function importRow(array $overrides = []): Collection
    {
        $row = collect([
            'wheretoeat_id' => 1,
            'name' => 'Test Branch',
            'country' => 'England',
            'county' => 'Cheshire',
            'town' => 'Crewe',
            'area' => null,
            'address' => '1 High Street, Crewe, CW1 1AA',
            ...$overrides,
        ]);

        return (new WteNationwideImport())->collection(collect([$row]))->first();
    }
}
