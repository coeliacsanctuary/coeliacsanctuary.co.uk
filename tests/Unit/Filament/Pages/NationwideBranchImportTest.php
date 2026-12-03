<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Pages;

use App\Actions\EatingOut\ImportNationwideBranchesAction;
use App\DataObjects\EatingOut\LatLng;
use App\Filament\Pages\NationwideBranchImport;
use App\Models\User;
use App\Services\EatingOut\LocationSearchService;
use Database\Seeders\EateryScaffoldingSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NationwideBranchImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(EateryScaffoldingSeeder::class);

        $this->mock(LocationSearchService::class)
            ->expects('getLatLng')
            ->zeroOrMoreTimes()
            ->andReturn(new LatLng(53.1, -2.4));

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itLoadsThePageOnTheUploadStep(): void
    {
        $this->page()
            ->assertOk()
            ->assertSet('step', 'upload')
            ->assertSee('Submit');
    }

    #[Test]
    public function itRequiresACsv(): void
    {
        $this->page()
            ->call('process')
            ->assertHasFormErrors(['csv' => 'required'])
            ->assertSet('step', 'upload');
    }

    #[Test]
    public function itOnlyAcceptsACsv(): void
    {
        $this->page()
            ->fillForm(['csv' => UploadedFile::fake()->image('branches.jpg')])
            ->call('process')
            ->assertHasFormErrors(['csv'])
            ->assertSet('step', 'upload');
    }

    #[Test]
    public function itChecksTheUploadedCsvAndShowsTheResults(): void
    {
        $this->uploadCsv()
            ->assertHasNoFormErrors()
            ->assertSet('step', 'check')
            ->assertCount('items', 2)
            ->assertSee('England - (1)')
            ->assertSee('Cheshire - (1)')
            ->assertSee('Nantwich - (NEW)')
            ->assertSee('53.1, -2.4')
            ->assertSee('Add Verified Places');
    }

    #[Test]
    public function itHighlightsTheRowsThatFailedTheCheck(): void
    {
        $this->uploadCsv()
            ->assertSee("Can't find country - Narnia")
            ->assertSeeHtml('bg-danger-50');
    }

    #[Test]
    public function itAddsTheVerifiedPlacesAndShowsTheSummary(): void
    {
        $this->expectAction(ImportNationwideBranchesAction::class, return: [
            'total' => 2,
            'rejected' => 1,
            'processed' => 1,
            'added' => 0,
            'failed' => 1,
            'errors' => ['Good Branch' => 'Something went wrong'],
        ]);

        $this->uploadCsv()
            ->callAction(TestAction::make('add')->schemaComponent('add-actions', schema: 'content'))
            ->assertSet('step', 'complete')
            ->assertSee('Import Complete')
            ->assertSee('Total Items Sent: 2')
            ->assertSee('Total Items Rejected (Import not valid): 1')
            ->assertSee('Total Items Processed: 1')
            ->assertSee('Places Added: 0')
            ->assertSee('Failures: 1')
            ->assertSchemaComponentVisible('failures::section', 'content')
            ->assertSeeHtml('<strong>Good Branch</strong> - Something went wrong');
    }

    #[Test]
    public function itDoesNotShowTheFailuresWhenEverythingWasAdded(): void
    {
        $this->expectAction(ImportNationwideBranchesAction::class, return: [
            'total' => 1,
            'rejected' => 0,
            'processed' => 1,
            'added' => 1,
            'failed' => 0,
            'errors' => [],
        ]);

        $this->uploadCsv()
            ->callAction(TestAction::make('add')->schemaComponent('add-actions', schema: 'content'))
            ->assertSee('Places Added: 1')
            ->assertSchemaComponentHidden('failures::section', 'content');
    }

    protected function uploadCsv(): Testable
    {
        $csv = implode("\n", [
            'wheretoeat_id,name,country,county,town,area,address',
            '1,Good Branch,England,Cheshire,Nantwich,,"1 High Street, Nantwich, CW5 5AA"',
            '1,Bad Branch,Narnia,Cheshire,Crewe,,"1 High Street, Crewe, CW1 1AA"',
        ]);

        return $this->page()
            ->fillForm(['csv' => UploadedFile::fake()->createWithContent('branches.csv', $csv)])
            ->call('process');
    }

    protected function page(): Testable
    {
        return Livewire::test(NationwideBranchImport::class);
    }
}
