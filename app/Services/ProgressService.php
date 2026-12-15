<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserProgress;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProgressService
{
    public const int DEFAULT_DAILY_GOAL_XP = 50;

    public const int DEFAULT_LESSON_XP = 20;

    /**
     * Retrieve or initialize the user's progress record.
     */
    public function getOrCreateProgress(User $user): UserProgress
    {
        return UserProgress::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'total_xp' => 0,
                'daily_goal_xp' => self::DEFAULT_DAILY_GOAL_XP,
                'daily_xp_earned' => 0,
                'lessons_completed' => 0,
                'current_streak' => 0,
                'longest_streak' => 0,
                'streak_freezes' => 0,
            ],
        );
    }

    /**
     * Validate and update streak state against the current date using available streak freezes.
     *
     * @return array{progress: UserProgress, freezes_consumed: int, streak_broken: bool}
     */
    public function validateStreak(User $user, ?CarbonInterface $today = null): array
    {
        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $targetDay): array {
            $progress = $this->lockOrCreateProgress($user);

            return $this->applyStreakValidation($progress, $targetDay);
        });
    }

    /**
     * Record a lesson completion, award XP, evaluate daily goal status, and update streaks.
     *
     * @return array{
     *     progress: UserProgress,
     *     xp_awarded: int,
     *     daily_xp_earned: int,
     *     daily_goal_xp: int,
     *     daily_goal_met: bool,
     *     current_streak: int,
     *     longest_streak: int,
     *     streak_freezes: int,
     *     freezes_consumed: int,
     *     streak_broken: bool
     * }
     */
    public function completeLesson(
        User $user,
        int $xpEarned = self::DEFAULT_LESSON_XP,
        ?CarbonInterface $today = null,
    ): array {
        if ($xpEarned < 0) {
            throw new InvalidArgumentException('Lesson XP cannot be negative.');
        }

        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $xpEarned, $targetDay): array {
            $progress = $this->lockOrCreateProgress($user);
            $validation = $this->applyStreakValidation($progress, $targetDay);

            $isNewActivityDay = ! $progress->last_activity_date
                || ! $progress->last_activity_date->isSameDay($targetDay);

            if ($isNewActivityDay) {
                $progress->daily_xp_earned = 0;
                $progress->current_streak = $progress->current_streak + 1;
            } elseif ($progress->current_streak === 0) {
                $progress->current_streak = 1;
            }

            $progress->daily_xp_earned += $xpEarned;
            $progress->total_xp += $xpEarned;
            $progress->lessons_completed += 1;
            $progress->longest_streak = max($progress->longest_streak, $progress->current_streak);
            $progress->last_activity_date = $targetDay->toDateString();
            $progress->save();

            return [
                'progress' => $progress,
                'xp_awarded' => $xpEarned,
                'daily_xp_earned' => $progress->daily_xp_earned,
                'daily_goal_xp' => $progress->daily_goal_xp,
                'daily_goal_met' => $progress->isDailyGoalMet($targetDay),
                'current_streak' => $progress->current_streak,
                'longest_streak' => $progress->longest_streak,
                'streak_freezes' => $progress->streak_freezes,
                'freezes_consumed' => $validation['freezes_consumed'],
                'streak_broken' => $validation['streak_broken'],
            ];
        });
    }

    /**
     * Update the user's daily XP target.
     */
    public function updateDailyGoal(User $user, int $dailyGoalXp): UserProgress
    {
        if ($dailyGoalXp < 1) {
            throw new InvalidArgumentException('Daily goal XP must be at least 1.');
        }

        return DB::transaction(function () use ($user, $dailyGoalXp): UserProgress {
            $progress = $this->lockOrCreateProgress($user);
            $progress->daily_goal_xp = $dailyGoalXp;
            $progress->save();

            return $progress;
        });
    }

    /**
     * Grant one or more streak freeze tokens to a user.
     */
    public function grantStreakFreezes(User $user, int $count = 1): UserProgress
    {
        if ($count < 1) {
            throw new InvalidArgumentException('Freeze count must be at least 1.');
        }

        return DB::transaction(function () use ($user, $count): UserProgress {
            $progress = $this->lockOrCreateProgress($user);
            $progress->streak_freezes += $count;
            $progress->save();

            return $progress;
        });
    }

    /**
     * Return a full snapshot of the user's daily goal and streak status after validation.
     *
     * @return array{
     *     total_xp: int,
     *     daily_xp_earned: int,
     *     daily_goal_xp: int,
     *     daily_goal_met: bool,
     *     lessons_completed: int,
     *     current_streak: int,
     *     longest_streak: int,
     *     streak_freezes: int,
     *     last_activity_date: string|null,
     *     last_freeze_used_at: string|null,
     *     freezes_consumed: int,
     *     streak_broken: bool
     * }
     */
    public function getStatus(User $user, ?CarbonInterface $today = null): array
    {
        $targetDay = ($today ?? Carbon::today())->startOfDay();
        $validation = $this->validateStreak($user, $targetDay);
        $progress = $validation['progress'];

        return [
            'total_xp' => $progress->total_xp,
            'daily_xp_earned' => $progress->dailyXpForDate($targetDay),
            'daily_goal_xp' => $progress->daily_goal_xp,
            'daily_goal_met' => $progress->isDailyGoalMet($targetDay),
            'lessons_completed' => $progress->lessons_completed,
            'current_streak' => $progress->current_streak,
            'longest_streak' => $progress->longest_streak,
            'streak_freezes' => $progress->streak_freezes,
            'last_activity_date' => $progress->last_activity_date?->toDateString(),
            'last_freeze_used_at' => $progress->last_freeze_used_at?->toDateString(),
            'freezes_consumed' => $validation['freezes_consumed'],
            'streak_broken' => $validation['streak_broken'],
        ];
    }

    private function lockOrCreateProgress(User $user): UserProgress
    {
        $progress = UserProgress::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if ($progress) {
            return $progress;
        }

        $this->getOrCreateProgress($user);

        return UserProgress::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Validate missed days between last_activity_date and $targetDay, consuming freezes if sufficient.
     *
     * @return array{progress: UserProgress, freezes_consumed: int, streak_broken: bool}
     */
    private function applyStreakValidation(UserProgress $progress, CarbonInterface $targetDay): array
    {
        if (! $progress->last_activity_date || $progress->current_streak === 0) {
            return [
                'progress' => $progress,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $lastActive = $progress->last_activity_date->copy()->startOfDay();
        if ($lastActive->greaterThanOrEqualTo($targetDay)) {
            return [
                'progress' => $progress,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $daysSinceLastActivity = (int) $lastActive->diffInDays($targetDay);
        if ($daysSinceLastActivity <= 1) {
            return [
                'progress' => $progress,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $missedDays = $daysSinceLastActivity - 1;

        if ($progress->streak_freezes >= $missedDays) {
            $yesterday = $targetDay->copy()->subDay();
            $progress->streak_freezes -= $missedDays;
            $progress->last_freeze_used_at = $yesterday->toDateString();
            // Advance last_activity_date to yesterday so repeated checks today do not re-consume freezes.
            $progress->last_activity_date = $yesterday->toDateString();
            $progress->daily_xp_earned = 0;
            $progress->save();

            return [
                'progress' => $progress,
                'freezes_consumed' => $missedDays,
                'streak_broken' => false,
            ];
        }

        $progress->current_streak = 0;
        $progress->daily_xp_earned = 0;
        $progress->save();

        return [
            'progress' => $progress,
            'freezes_consumed' => 0,
            'streak_broken' => true,
        ];
    }
}
