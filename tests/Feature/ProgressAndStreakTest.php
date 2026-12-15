<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProgressAndStreakTest extends TestCase
{
    use RefreshDatabase;

    private ProgressService $progressService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->progressService = new ProgressService;
    }

    public function test_daily_goal_and_xp_accumulate_and_reset_on_new_day(): void
    {
        $user = User::factory()->create();
        $day1 = Carbon::parse('2026-12-10');
        $day2 = Carbon::parse('2026-12-11');

        $this->progressService->updateDailyGoal($user, 40);

        $first = $this->progressService->completeLesson($user, 25, $day1);
        $this->assertSame(25, $first['daily_xp_earned']);
        $this->assertFalse($first['daily_goal_met']);
        $this->assertSame(1, $first['current_streak']);

        $second = $this->progressService->completeLesson($user, 20, $day1);
        $this->assertSame(45, $second['daily_xp_earned']);
        $this->assertTrue($second['daily_goal_met']);
        $this->assertSame(1, $second['current_streak']);
        $this->assertSame(45, $second['progress']->total_xp);
        $this->assertSame(2, $second['progress']->lessons_completed);

        $nextDay = $this->progressService->completeLesson($user, 15, $day2);
        $this->assertSame(15, $nextDay['daily_xp_earned']);
        $this->assertFalse($nextDay['daily_goal_met']);
        $this->assertSame(2, $nextDay['current_streak']);
        $this->assertSame(2, $nextDay['longest_streak']);
        $this->assertSame(60, $nextDay['progress']->total_xp);
    }

    public function test_streak_freeze_preserves_streak_across_missed_days_and_breaks_when_insufficient(): void
    {
        $user = User::factory()->create();
        $day1 = Carbon::parse('2026-12-10');
        $day2 = Carbon::parse('2026-12-11');
        $day4 = Carbon::parse('2026-12-13'); // Missed day 3 (1 missed day)

        $this->progressService->completeLesson($user, 20, $day1);
        $this->progressService->completeLesson($user, 20, $day2);
        $this->progressService->grantStreakFreezes($user, 1);

        // Checking status on day 4 consumes 1 freeze and preserves streak of 2
        $status = $this->progressService->getStatus($user, $day4);
        $this->assertSame(2, $status['current_streak']);
        $this->assertSame(0, $status['streak_freezes']);
        $this->assertSame(1, $status['freezes_consumed']);
        $this->assertFalse($status['streak_broken']);

        // Repeated status check on the same day must not break or re-consume
        $repeatStatus = $this->progressService->getStatus($user, $day4);
        $this->assertSame(2, $repeatStatus['current_streak']);
        $this->assertSame(0, $repeatStatus['freezes_consumed']);

        // Completing a lesson on day 4 increments preserved streak to 3
        $resumed = $this->progressService->completeLesson($user, 20, $day4);
        $this->assertSame(3, $resumed['current_streak']);
        $this->assertSame(3, $resumed['longest_streak']);

        // Missing day 5 with 0 freezes breaks the streak on day 6
        $day6 = Carbon::parse('2026-12-15');
        $brokenStatus = $this->progressService->getStatus($user, $day6);
        $this->assertSame(0, $brokenStatus['current_streak']);
        $this->assertSame(3, $brokenStatus['longest_streak']);
        $this->assertTrue($brokenStatus['streak_broken']);
    }

    public function test_progress_endpoints_work_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $q1 = Question::factory()->create(['xp_value' => 15]);
        $q2 = Question::factory()->create(['xp_value' => 25]);

        $this->getJson('/api/progress')->assertUnauthorized();

        $this->actingAs($user)
            ->patchJson('/api/progress/daily-goal', ['daily_goal_xp' => 40])
            ->assertOk()
            ->assertJsonPath('data.daily_goal_xp', 40);

        $this->actingAs($user)
            ->postJson('/api/progress/streak-freezes', ['count' => 2])
            ->assertOk()
            ->assertJsonPath('data.streak_freezes', 2);

        $this->actingAs($user)
            ->postJson('/api/progress/lessons/complete', [
                'question_ids' => [$q1->id, $q2->id],
            ])
            ->assertOk()
            ->assertJsonPath('data.xp_awarded', 40)
            ->assertJsonPath('data.daily_goal_met', true)
            ->assertJsonPath('data.current_streak', 1);
    }
}
