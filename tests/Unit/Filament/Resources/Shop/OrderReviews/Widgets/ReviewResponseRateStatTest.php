<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Resources\Shop\OrderReviews\Widgets;

use App\Filament\Resources\Shop\OrderReviews\Widgets\ReviewResponseRateStat;
use App\Models\Shop\ShopOrderReview;
use App\Models\Shop\ShopOrderReviewInvitation;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class ReviewResponseRateStatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-25 12:00:00'));
    }

    #[Test]
    public function itShowsTheReviewsAsAPercentageOfInvitationsSentInThePastSevenDaysByDefault(): void
    {
        $this->invitation('2026-11-24 09:00:00');
        $this->invitation('2026-11-23 09:00:00');
        $this->invitation('2026-11-22 09:00:00');
        $this->invitation('2026-11-21 09:00:00');
        $this->invitation('2026-11-10 09:00:00');

        $this->review('2026-11-25 09:00:00');
        $this->review('2026-11-10 09:00:00');

        $stat = $this->stat();

        $this->assertSame('25%', $stat->getValue());
        $this->assertSame('1 of 4 invitations', $stat->getDescription());

        Livewire::test(ReviewResponseRateStat::class)->assertSeeTextInOrder(['Response Rate', '25%']);
    }

    #[Test]
    public function itWidensTheWindowWhenFiltered(): void
    {
        $this->invitation('2026-11-24 09:00:00');
        $this->invitation('2026-11-10 09:00:00');
        $this->invitation('2026-11-09 09:00:00');

        $this->review('2026-11-10 09:00:00');

        $this->assertSame('33.33%', $this->stat('30')->getValue());
    }

    #[Test]
    public function itShowsZeroWhenNoInvitationsWereSent(): void
    {
        $this->review('2026-11-25 09:00:00');

        $stat = $this->stat();

        $this->assertSame('0%', $stat->getValue());
        $this->assertSame('1 of 0 invitations', $stat->getDescription());
    }

    protected function invitation(string $sentAt): ShopOrderReviewInvitation
    {
        return $this->create(ShopOrderReviewInvitation::class, ['sent' => true, 'sent_at' => Carbon::parse($sentAt)]);
    }

    protected function review(string $at): ShopOrderReview
    {
        return $this->create(ShopOrderReview::class, ['created_at' => Carbon::parse($at)]);
    }

    protected function stat(string $filter = '7'): Stat
    {
        $widget = Livewire::test(ReviewResponseRateStat::class)->set('filter', $filter)->instance();

        $this->assertInstanceOf(ReviewResponseRateStat::class, $widget);

        return new ReflectionMethod($widget, 'stat')->invoke($widget);
    }
}
