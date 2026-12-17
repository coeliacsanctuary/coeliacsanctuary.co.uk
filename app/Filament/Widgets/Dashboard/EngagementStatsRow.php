<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\AskSealiac\AskSealiacChats\AskSealiacChatResource;
use App\Models\AskSealiacChat;
use App\Models\Comments\Comment;
use App\Models\EatingOut\EateryReview;
use App\Models\EatingOut\EateryTrip;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

class EngagementStatsRow extends DashboardStatsRow
{
    #[Override]
    protected ?string $heading = 'Engagement';

    #[Override]
    protected int|array|null $columns = ['@xl' => 5, '!@lg' => 5];

    /** @return array<Stat> */
    protected function getStats(): array
    {
        return [
            $this->stat(
                'Eatery reviews',
                fn (CarbonImmutable $from, CarbonImmutable $to): int => EateryReview::query()->withoutGlobalScopes()->whereBetween('created_at', [$from, $to])->count(),
                $this->count(...),
            ),
            $this->stat(
                'Comments',
                fn (CarbonImmutable $from, CarbonImmutable $to): int => Comment::query()->withoutGlobalScopes()->whereBetween('created_at', [$from, $to])->count(),
                $this->count(...),
            ),
            $this->stat(
                'Ask Sealiac conversations',
                fn (CarbonImmutable $from, CarbonImmutable $to): int => AskSealiacChat::query()->has('messages', '>', 1)->whereBetween('created_at', [$from, $to])->count(),
                $this->count(...),
            )->url(AskSealiacChatResource::getUrl()),
            $this->stat(
                'Trips planned',
                fn (CarbonImmutable $from, CarbonImmutable $to): int => EateryTrip::query()->whereBetween('created_at', [$from, $to])->count(),
                $this->count(...),
            ),
            $this->stat(
                'Trips revisited',
                fn (CarbonImmutable $from, CarbonImmutable $to): int => EateryTrip::query()
                    ->whereRaw('last_visited_at > DATE_ADD(created_at, INTERVAL 1 HOUR)')
                    ->whereBetween('last_visited_at', [$from, $to])
                    ->count(),
                $this->count(...),
            ),
        ];
    }
}
