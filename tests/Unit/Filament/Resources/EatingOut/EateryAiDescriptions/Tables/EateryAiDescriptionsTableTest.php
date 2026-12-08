<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryAiDescriptions\Tables;

use App\Filament\Resources\EatingOut\EateryAiDescriptions\Pages\ListEateryAiDescriptions;
use App\Models\EateryAiDescription;
use App\Models\EatingOut\Eatery;
use App\Models\User;
use Database\Seeders\EateryScaffoldingSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EateryAiDescriptionsTableTest extends TestCase
{
    protected Eatery $eatery;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(EateryScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));

        $this->eatery = $this->create(Eatery::class, ['name' => 'Test Eatery', 'info' => 'The old description']);
    }

    #[Test]
    public function itShowsTheOldestDescriptionsFirst(): void
    {
        $first = $this->description();
        $second = $this->description();
        $third = $this->description();

        Livewire::test(ListEateryAiDescriptions::class)
            ->assertCanSeeTableRecords([$first, $second, $third], inOrder: true);
    }

    #[Test]
    public function itShowsTheEateryTheNewDescriptionAndTheOldDescription(): void
    {
        $description = $this->description(['description' => 'The new description']);

        Livewire::test(ListEateryAiDescriptions::class)
            ->assertTableColumnStateSet('eatery.name', 'Test Eatery', $description)
            ->assertTableColumnStateSet('description', 'The new description', $description)
            ->assertTableColumnStateSet('old_description', 'The old description', $description);
    }

    #[Test]
    public function itUpdatesTheDescriptionWithoutChangingTheEatery(): void
    {
        $description = $this->description(['description' => 'The new description']);

        Livewire::test(ListEateryAiDescriptions::class)
            ->callAction(TestAction::make('edit')->table($description), ['description' => 'A tweaked description'])
            ->assertHasNoFormErrors();

        $this->assertSame('A tweaked description', $description->refresh()->description);
        $this->assertSame('The old description', $this->eatery->refresh()->info);
    }

    /** @param array<string, mixed> $attributes */
    protected function description(array $attributes = []): EateryAiDescription
    {
        return $this->create(EateryAiDescription::class, ['wheretoeat_id' => $this->eatery->id, ...$attributes]);
    }
}
