<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\DailyLog;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Models\UserLessonProgress;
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

    public function test_completing_lessons_updates_user_xp_daily_logs_and_unlocks_next_lesson(): void
    {
        $user = User::factory()->create(['daily_goal_xp' => 40]);
        $module = Module::factory()->create(['order_index' => 1]);
        $lesson1 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 1, 'xp_reward' => 25]);
        $lesson2 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 2, 'xp_reward' => 20]);

        $day1 = Carbon::parse('2026-12-10');
        $day2 = Carbon::parse('2026-12-11');

        $first = $this->progressService->completeLesson($user, $lesson1, 90, $day1);
        $this->assertTrue($first['passed']);
        $this->assertSame(25, $first['xp_awarded']);
        $this->assertSame(25, $first['daily_xp_earned']);
        $this->assertFalse($first['daily_goal_met']);
        $this->assertSame(1, $first['current_streak']);
        $this->assertSame(LessonStatus::Completed, $first['lesson_progress']->status);

        // Next lesson is automatically unlocked
        $nextProgress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson2->id)
            ->first();
        $this->assertNotNull($nextProgress);
        $this->assertSame(LessonStatus::Unlocked, $nextProgress->status);

        // Second lesson on same day meets the daily goal
        $second = $this->progressService->completeLesson($user, $lesson2, 80, $day1);
        $this->assertSame(45, $second['daily_xp_earned']);
        $this->assertTrue($second['daily_goal_met']);
        $this->assertSame(1, $second['current_streak']);
        $this->assertSame(45, $second['total_xp']);
        $this->assertSame(2, $second['daily_log']->lessons_completed);

        // Next day creates a fresh DailyLog and increments streak
        $nextDay = $this->progressService->completeLesson($user, $lesson1, 100, $day2);
        $this->assertSame(25, $nextDay['daily_xp_earned']);
        $this->assertFalse($nextDay['daily_goal_met']);
        $this->assertSame(2, $nextDay['current_streak']);
        $this->assertSame(2, $nextDay['longest_streak']);
        $this->assertSame(70, $nextDay['total_xp']);
        $this->assertSame(2, DailyLog::query()->where('user_id', $user->id)->count());
    }

    public function test_streak_freeze_preserves_streak_across_missed_days_and_breaks_when_insufficient(): void
    {
        $user = User::factory()->create();
        $lesson = Lesson::factory()->create(['xp_reward' => 20]);

        $day1 = Carbon::parse('2026-12-10');
        $day2 = Carbon::parse('2026-12-11');
        $day4 = Carbon::parse('2026-12-13'); // 1 missed day (day 3)

        $this->progressService->completeLesson($user, $lesson, 100, $day1);
        $this->progressService->completeLesson($user, $lesson, 100, $day2);
        $this->progressService->grantStreakFreezes($user, 1);

        $status = $this->progressService->getStatus($user, $day4);
        $this->assertSame(2, $status['current_streak']);
        $this->assertSame(0, $status['streak_freezes']);
        $this->assertSame(1, $status['freezes_consumed']);
        $this->assertFalse($status['streak_broken']);

        // Repeated status check on the same day must not re-consume or break
        $repeatStatus = $this->progressService->getStatus($user, $day4);
        $this->assertSame(2, $repeatStatus['current_streak']);
        $this->assertSame(0, $repeatStatus['freezes_consumed']);

        // Completing a lesson on day 4 increments preserved streak to 3
        $resumed = $this->progressService->completeLesson($user, $lesson, 85, $day4);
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
        $lesson = Lesson::factory()->create(['xp_reward' => 40]);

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
            ->postJson("/api/lessons/{$lesson->id}/complete", ['score_percentage' => 95])
            ->assertOk()
            ->assertJsonPath('data.passed', true)
            ->assertJsonPath('data.xp_awarded', 40)
            ->assertJsonPath('data.daily_goal_met', true)
            ->assertJsonPath('data.current_streak', 1)
            ->assertJsonPath('data.status', 'completed');
    }
}
