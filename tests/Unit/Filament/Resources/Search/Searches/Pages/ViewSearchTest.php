<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Search\Searches\Pages;

use App\Filament\Resources\Search\Searches\Pages\ViewSearch;
use App\Models\Search\Search;
use App\Models\Search\SearchAiResponse;
use App\Models\SearchHistory;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ViewSearchTest extends TestCase
{
    protected Search $search;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->actingAs($this->create(User::class));

        $this->search = $this->create(Search::class, ['term' => 'gluten free bread']);
    }

    #[Test]
    public function itShowsTheTermAndHowManyTimesItHasBeenSearched(): void
    {
        $this->create(SearchHistory::class, ['search_id' => $this->search->id]);
        $this->create(SearchHistory::class, ['search_id' => $this->search->id]);

        $this->viewPage()->assertSchemaStateSet([
            'term' => 'gluten free bread',
            'history_count' => 2,
        ], 'infolist');
    }

    #[Test]
    public function itCannotBeEditedOrDeleted(): void
    {
        $this->viewPage()
            ->assertActionDoesNotExist('edit')
            ->assertActionDoesNotExist('delete');
    }

    #[Test]
    public function itHidesTheAiScoringWhenTheTermHasNoAiResponse(): void
    {
        $this->viewPage()->assertDontSee('AI Scoring');
    }

    #[Test]
    public function itFillsTheAiScoringFormFromTheAiResponse(): void
    {
        $this->aiResponse();

        $this->viewPage()->assertSchemaStateSet([
            'blogs' => 10,
            'recipes' => 20,
            'eateries' => 30,
            'shop' => 40,
            'explanation' => 'Mostly recipes',
        ], 'aiScoringForm');
    }

    #[Test]
    public function itSavesTheAiScoring(): void
    {
        $aiResponse = $this->aiResponse();

        $this->viewPage()
            ->fillForm(['blogs' => 50, 'recipes' => 60, 'eateries' => 70, 'shop' => 80], 'aiScoringForm')
            ->call('saveAiScoring')
            ->assertHasNoFormErrors([], 'aiScoringForm')
            ->assertNotified('AI scoring saved');

        $aiResponse->refresh();

        $this->assertSame(50, $aiResponse->blogs);
        $this->assertSame(60, $aiResponse->recipes);
        $this->assertSame(70, $aiResponse->eateries);
        $this->assertSame(80, $aiResponse->shop);
        $this->assertSame('Mostly recipes', $aiResponse->explanation);
    }

    #[Test]
    #[DataProvider('invalidScores')]
    public function itValidatesTheAiScores(mixed $score, string $rule): void
    {
        $this->aiResponse();

        $this->viewPage()
            ->fillForm(['blogs' => $score], 'aiScoringForm')
            ->call('saveAiScoring')
            ->assertHasFormErrors(['blogs' => $rule], 'aiScoringForm');

        $this->assertSame(10, $this->search->aiResponse()->sole()->blogs);
    }

    /** @return array<string, array{mixed, string}> */
    public static function invalidScores(): array
    {
        return [
            'missing' => [null, 'required'],
            'below zero' => [-1, 'min'],
            'above one hundred' => [101, 'max'],
        ];
    }

    #[Test]
    public function itDeletesTheAiScoring(): void
    {
        $this->aiResponse();

        $this->viewPage()
            ->callAction(TestAction::make('deleteAiScoring')->schemaComponent('aiScoring', 'content'))
            ->assertNotified('AI scoring deleted');

        $this->assertDatabaseEmpty(SearchAiResponse::class);
    }

    protected function aiResponse(): SearchAiResponse
    {
        return $this->create(SearchAiResponse::class, [
            'search_id' => $this->search->id,
            'blogs' => 10,
            'recipes' => 20,
            'eateries' => 30,
            'shop' => 40,
            'explanation' => 'Mostly recipes',
        ]);
    }

    protected function viewPage(): Testable
    {
        return Livewire::test(ViewSearch::class, ['record' => $this->search->id]);
    }
}
