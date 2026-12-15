<?php

namespace Tests\Unit;

use App\Models\DailyLog;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GamificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private GamificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(GamificationService::class);
    }

    public function test_award_xp_updates_total_xp_level_and_daily_log(): void
    {
        $user = User::factory()->create(['daily_goal_xp' => 50]);
        $today = Carbon::parse('2026-12-15');

        $updated = $this->service->awardXp($user, 60, $today);
        $this->assertSame(60, $updated->total_xp);
        $this->assertSame(1, $updated->level);

        $log = DailyLog::query()->where('user_id', $user->id)->whereDate('activity_date', $today)->first();
        $this->assertNotNull($log);
        $this->assertSame(60, $log->xp_earned);
        $this->assertTrue($log->goal_met);

        $leveledUp = $this->service->awardXp($user, 50, $today);
        $this->assertSame(110, $leveledUp->total_xp);
        $this->assertSame(2, $leveledUp->level);
    }

    public function test_update_streak_increments_consumes_freeze_and_resets_to_one(): void
    {
        $user = User::factory()->create(['streak_freezes' => 1]);
        $day1 = Carbon::parse('2026-12-10');
        $day2 = Carbon::parse('2026-12-11');
        $day4 = Carbon::parse('2026-12-13'); // 1 missed day -> consumes 1 freeze
        $day7 = Carbon::parse('2026-12-16'); // 2 missed days, 0 freezes -> resets to 1

        $u1 = $this->service->updateStreak($user, $day1);
        $this->assertSame(1, $u1->current_streak);

        $u2 = $this->service->updateStreak($user, $day2);
        $this->assertSame(2, $u2->current_streak);

        $u4 = $this->service->updateStreak($user, $day4);
        $this->assertSame(3, $u4->current_streak);
        $this->assertSame(0, $u4->streak_freezes);
        $this->assertSame(3, $u4->longest_streak);

        $u7 = $this->service->updateStreak($user, $day7);
        $this->assertSame(1, $u7->current_streak);
        $this->assertSame(3, $u7->longest_streak);
    }

    public function test_lose_heart_and_automatic_two_hour_recharge(): void
    {
        $user = User::factory()->create(['hearts' => 5]);
        $t0 = Carbon::parse('2026-12-15 10:00:00');

        $afterOne = $this->service->loseHeart($user, $t0);
        $this->assertSame(4, $afterOne->hearts);
        $this->assertNotNull($afterOne->hearts_updated_at);

        $afterTwo = $this->service->loseHeart($user, $t0->copy()->addMinutes(30));
        $this->assertSame(3, $afterTwo->hearts);

        // After 1 hour total -> no recharge yet
        $afterOneHour = $this->service->rechargeHearts($user, $t0->copy()->addHour());
        $this->assertSame(3, $afterOneHour->hearts);

        // After 2 hours -> +1 heart (4)
        $afterTwoHours = $this->service->rechargeHearts($user, $t0->copy()->addHours(2));
        $this->assertSame(4, $afterTwoHours->hearts);
        $this->assertNotNull($afterTwoHours->hearts_updated_at);

        // After 5 hours -> capped at MAX_HEARTS (5) and timer cleared
        $afterFiveHours = $this->service->rechargeHearts($user, $t0->copy()->addHours(5));
        $this->assertSame(5, $afterFiveHours->hearts);
        $this->assertNull($afterFiveHours->hearts_updated_at);
    }
}
