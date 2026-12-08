<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\EatingOut;

use App\Actions\EatingOut\ImportNationwideBranchesAction;
use App\Models\EatingOut\Eatery;
use App\Models\EatingOut\EateryArea;
use App\Models\EatingOut\EateryCounty;
use App\Models\EatingOut\EateryTown;
use App\Models\EatingOut\NationwideBranch;
use Database\Seeders\EateryScaffoldingSeeder;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImportNationwideBranchesActionTest extends TestCase
{
    protected Eatery $eatery;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Sleep::fake();

        $this->seed(EateryScaffoldingSeeder::class);

        $this->eatery = $this->create(Eatery::class);
    }

    #[Test]
    public function itCreatesABranchFromAVerifiedRow(): void
    {
        $this->import([$this->row()]);

        $branch = NationwideBranch::query()->withoutGlobalScopes()->sole();

        $this->assertEquals($this->eatery->id, $branch->wheretoeat_id);
        $this->assertEquals('Test Branch', $branch->name);
        $this->assertEquals(1, $branch->country_id);
        $this->assertEquals(1, $branch->county_id);
        $this->assertEquals(1, $branch->town_id);
        $this->assertNull($branch->area_id);
        $this->assertEquals("1 High Street\nCrewe\nCW1 1AA", $branch->address);
        $this->assertEquals('53.1', $branch->lat);
        $this->assertEquals('-2.4', $branch->lng);
        $this->assertTrue($branch->live);
    }

    #[Test]
    public function itCreatesANewCountyTownAndAreaAndLinksTheBranchToThem(): void
    {
        $this->import([$this->row([
            'county' => ['id' => 'NEW', 'name' => 'Staffordshire'],
            'town' => ['id' => 'NEW', 'name' => 'Stoke on Trent'],
            'area' => ['id' => 'NEW', 'name' => 'Hanley'],
        ])]);

        $county = EateryCounty::query()->withoutGlobalScopes()->where('county', 'Staffordshire')->sole();
        $town = EateryTown::query()->withoutGlobalScopes()->where('town', 'Stoke on Trent')->sole();
        $area = EateryArea::query()->withoutGlobalScopes()->where('area', 'Hanley')->sole();

        $this->assertEquals(1, $county->country_id);
        $this->assertEquals($county->id, $town->county_id);
        $this->assertEquals($town->id, $area->town_id);

        $branch = NationwideBranch::query()->withoutGlobalScopes()->sole();

        $this->assertEquals($county->id, $branch->county_id);
        $this->assertEquals($town->id, $branch->town_id);
        $this->assertEquals($area->id, $branch->area_id);
    }

    #[Test]
    public function itCreatesANewTownInAnExistingCounty(): void
    {
        $this->import([$this->row(['town' => ['id' => 'NEW', 'name' => 'Nantwich']])]);

        $town = EateryTown::query()->withoutGlobalScopes()->where('town', 'Nantwich')->sole();

        $this->assertEquals(1, $town->county_id);
        $this->assertEquals($town->id, NationwideBranch::query()->withoutGlobalScopes()->sole()->town_id);
    }

    #[Test]
    public function itOnlyCreatesANewTownOnceWhenSeveralRowsShareIt(): void
    {
        $town = ['id' => 'NEW', 'name' => 'Nantwich'];

        $this->import([
            $this->row(['name' => 'First Branch', 'town' => $town]),
            $this->row(['name' => 'Second Branch', 'town' => $town]),
        ]);

        $this->assertEquals(1, EateryTown::query()->withoutGlobalScopes()->where('town', 'Nantwich')->count());
        $this->assertEquals(2, NationwideBranch::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function itSkipsRowsThatFailedTheCheck(): void
    {
        $result = $this->import([
            $this->row(),
            $this->row(['name' => 'Bad Branch', 'error' => true, 'message' => "Can't find country - Narnia"]),
        ]);

        $this->assertEquals(1, NationwideBranch::query()->withoutGlobalScopes()->count());
        $this->assertEquals(2, $result['total']);
        $this->assertEquals(1, $result['rejected']);
        $this->assertEquals(1, $result['processed']);
        $this->assertEquals(1, $result['added']);
    }

    #[Test]
    public function itRecordsABranchThatFailsToSaveAndCarriesOn(): void
    {
        $result = $this->import([
            $this->row(['name' => 'Broken Branch', 'lat' => null]),
            $this->row(['name' => 'Good Branch']),
        ]);

        $this->assertEquals('Good Branch', NationwideBranch::query()->withoutGlobalScopes()->sole()->name);
        $this->assertEquals(2, $result['processed']);
        $this->assertEquals(1, $result['added']);
        $this->assertEquals(1, $result['failed']);
        $this->assertArrayHasKey('Broken Branch', $result['errors']);
    }

    #[Test]
    public function itRegeneratesTheSlugsOnceAllTheBranchesAreAdded(): void
    {
        $this->import([
            $this->row(['address' => ['formatted' => "1 High Street\nCrewe\nCW1 1AA"]]),
            $this->row(['address' => ['formatted' => "2 Low Street\nCrewe\nCW2 2BB"]]),
        ]);

        $this->assertEquals(
            ['test-branch-cw1-1aa', 'test-branch-cw2-2bb'],
            NationwideBranch::query()->withoutGlobalScopes()->orderBy('id')->pluck('slug')->all(),
        );
    }

    #[Test]
    public function itPausesBeforeRegeneratingTheSlugs(): void
    {
        $this->import([$this->row()]);

        Sleep::assertSequence([Sleep::for(1)->second()]);
    }

    #[Test]
    public function itReturnsTheImportCounts(): void
    {
        $this->assertEquals([
            'total' => 1,
            'rejected' => 0,
            'processed' => 1,
            'added' => 1,
            'failed' => 0,
            'errors' => [],
        ], $this->import([$this->row()]));
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{total: int, rejected: int, processed: int, added: int, failed: int, errors: array<string, string>}
     */
    protected function import(array $rows): array
    {
        return $this->callAction(ImportNationwideBranchesAction::class, collect($rows));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function row(array $overrides = []): array
    {
        return [
            'error' => false,
            'message' => '',
            'wheretoeat_id' => $this->eatery->id,
            'name' => 'Test Branch',
            'country' => ['id' => 1, 'name' => 'England'],
            'county' => ['id' => 1, 'name' => 'Cheshire'],
            'town' => ['id' => 1, 'name' => 'Crewe'],
            'area' => ['id' => null, 'name' => null],
            'address' => ['formatted' => "1 High Street\nCrewe\nCW1 1AA"],
            'lat' => 53.1,
            'lng' => -2.4,
            'live' => true,
            ...$overrides,
        ];
    }
}
