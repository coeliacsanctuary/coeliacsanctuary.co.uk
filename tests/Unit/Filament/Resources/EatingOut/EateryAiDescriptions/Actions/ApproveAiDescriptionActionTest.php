<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\EatingOut\EateryAiDescriptions\Actions;

use App\Filament\Resources\EatingOut\EateryAiDescriptions\Pages\ListEateryAiDescriptions;
use App\Models\EateryAiDescription;
use App\Models\EatingOut\Eatery;
use App\Models\User;
use Database\Seeders\EateryScaffoldingSeeder;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApproveAiDescriptionActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->seed(EateryScaffoldingSeeder::class);

        $this->actingAs($this->create(User::class));
    }

    #[Test]
    public function itConfirmsBeforeRunning(): void
    {
        $description = $this->description();

        Livewire::test(ListEateryAiDescriptions::class)->assertActionExists(
            TestAction::make('approve')->table($description),
            fn (Action $action): bool => $action->isConfirmationRequired(),
        );
    }

    #[Test]
    public function itCopiesTheDescriptionToTheEateryAndDeletesIt(): void
    {
        $description = $this->description(['description' => 'The new description']);

        Livewire::test(ListEateryAiDescriptions::class)
            ->callAction(TestAction::make('approve')->table($description))
            ->assertNotified();

        $this->assertSame('The new description', $description->eatery->refresh()->info);
        $this->assertDatabaseEmpty(EateryAiDescription::class);
    }

    #[Test]
    public function itApprovesSeveralDescriptionsInBulk(): void
    {
        $first = $this->description(['description' => 'First description']);
        $second = $this->description(['description' => 'Second description']);
        $untouched = $this->description();

        Livewire::test(ListEateryAiDescriptions::class)
            ->selectTableRecords([$first, $second])
            ->callAction(TestAction::make('approve')->table()->bulk())
            ->assertNotified();

        $this->assertSame('First description', $first->eatery->refresh()->info);
        $this->assertSame('Second description', $second->eatery->refresh()->info);
        $this->assertDatabaseCount(EateryAiDescription::class, 1);
        $this->assertNotNull($untouched->fresh());
    }

    /** @param array<string, mixed> $attributes */
    protected function description(array $attributes = []): EateryAiDescription
    {
        return $this->create(EateryAiDescription::class, ['wheretoeat_id' => $this->create(Eatery::class)->id, ...$attributes]);
    }
}
