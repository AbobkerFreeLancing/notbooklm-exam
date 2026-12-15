<?php

namespace App\Services;

use App\Enums\LessonStatus;
use App\Models\DailyLog;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Models\UserLessonProgress;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProgressService
{
    public const int PASSING_SCORE_PERCENTAGE = 70;

    /**
     * Validate and update the user's streak against the given day using available streak freezes.
     *
     * @return array{user: User, freezes_consumed: int, streak_broken: bool}
     */
    public function validateStreak(User $user, ?CarbonInterface $today = null): array
    {
        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $targetDay): array {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $this->applyStreakValidation($lockedUser, $targetDay);
        });
    }

    /**
     * Record a lesson attempt, update user_lesson_progress, unlock next lesson on pass,
     * award XP, update daily_logs, and maintain streaks.
     *
     * @return array{
     *     lesson_progress: UserLessonProgress,
     *     daily_log: DailyLog,
     *     passed: bool,
     *     xp_awarded: int,
     *     total_xp: int,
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
        Lesson $lesson,
        int $scorePercentage = 100,
        ?CarbonInterface $today = null,
    ): array {
        if ($scorePercentage < 0 || $scorePercentage > 100) {
            throw new InvalidArgumentException('Score percentage must be between 0 and 100.');
        }

        $targetDay = ($today ?? Carbon::today())->startOfDay();
        $passed = $scorePercentage >= self::PASSING_SCORE_PERCENTAGE;
        $xpAwarded = $passed ? max(0, (int) $lesson->xp_reward) : 0;

        return DB::transaction(function () use ($user, $lesson, $scorePercentage, $targetDay, $passed, $xpAwarded): array {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $validation = $this->applyStreakValidation($lockedUser, $targetDay);

            $lessonProgress = $this->recordLessonProgress($lockedUser, $lesson, $scorePercentage, $passed, $targetDay);
            $dailyLog = $this->recordDailyLog($lockedUser, $xpAwarded, $passed, $targetDay);

            if ($passed) {
                $isNewActivityDay = ! $lockedUser->last_activity_date
                    || ! $lockedUser->last_activity_date->isSameDay($targetDay);

                if ($isNewActivityDay) {
                    $lockedUser->current_streak = $lockedUser->current_streak + 1;
                } elseif ($lockedUser->current_streak === 0) {
                    $lockedUser->current_streak = 1;
                }

                $lockedUser->total_xp += $xpAwarded;
                $lockedUser->level = max(1, 1 + intdiv($lockedUser->total_xp, GamificationService::XP_PER_LEVEL));
                $lockedUser->longest_streak = max($lockedUser->longest_streak, $lockedUser->current_streak);
                $lockedUser->last_activity_date = $targetDay->toDateString();
                $lockedUser->save();

                if ($lesson->module) {
                    $moduleLessonIds = $lesson->module->lessons()->where('is_published', true)->pluck('id');
                    $completedInModule = UserLessonProgress::query()
                        ->where('user_id', $lockedUser->id)
                        ->whereIn('lesson_id', $moduleLessonIds)
                        ->where('status', LessonStatus::Completed)
                        ->count();

                    $newSourceStatus = $moduleLessonIds->isNotEmpty() && $completedInModule >= $moduleLessonIds->count()
                        ? 'completed'
                        : 'in_progress';

                    $lesson->module->update(['source_status' => $newSourceStatus]);
                }
            }

            return [
                'lesson_progress' => $lessonProgress,
                'daily_log' => $dailyLog,
                'passed' => $passed,
                'xp_awarded' => $xpAwarded,
                'total_xp' => $lockedUser->total_xp,
                'daily_xp_earned' => $dailyLog->xp_earned,
                'daily_goal_xp' => $lockedUser->daily_goal_xp,
                'daily_goal_met' => $dailyLog->goal_met,
                'current_streak' => $lockedUser->current_streak,
                'longest_streak' => $lockedUser->longest_streak,
                'streak_freezes' => $lockedUser->streak_freezes,
                'freezes_consumed' => $validation['freezes_consumed'],
                'streak_broken' => $validation['streak_broken'],
            ];
        });
    }

    /**
     * Update the user's daily XP target and re-evaluate today's goal_met flag if a log exists.
     */
    public function updateDailyGoal(User $user, int $dailyGoalXp, ?CarbonInterface $today = null): User
    {
        if ($dailyGoalXp < 1) {
            throw new InvalidArgumentException('Daily goal XP must be at least 1.');
        }

        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $dailyGoalXp, $targetDay): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->daily_goal_xp = $dailyGoalXp;
            $lockedUser->save();

            $todayLog = DailyLog::query()
                ->where('user_id', $lockedUser->id)
                ->whereDate('activity_date', $targetDay->toDateString())
                ->first();

            if ($todayLog) {
                $todayLog->goal_met = $todayLog->xp_earned >= $dailyGoalXp;
                $todayLog->save();
            }

            return $lockedUser;
        });
    }

    /**
     * Grant one or more streak freeze tokens to a user.
     */
    public function grantStreakFreezes(User $user, int $count = 1): User
    {
        if ($count < 1) {
            throw new InvalidArgumentException('Freeze count must be at least 1.');
        }

        return DB::transaction(function () use ($user, $count): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $lockedUser->streak_freezes += $count;
            $lockedUser->save();

            return $lockedUser;
        });
    }

    /**
     * Return a full snapshot of gamification stats, today's daily goal status, and recent daily logs.
     *
     * @return array{
     *     total_xp: int,
     *     daily_xp_earned: int,
     *     daily_goal_xp: int,
     *     daily_goal_met: bool,
     *     lessons_completed_today: int,
     *     current_streak: int,
     *     longest_streak: int,
     *     streak_freezes: int,
     *     last_activity_date: string|null,
     *     freezes_consumed: int,
     *     streak_broken: bool,
     *     weekly_logs: array<int, array{activity_date: string, xp_earned: int, lessons_completed: int, goal_met: bool}>
     * }
     */
    public function getStatus(User $user, ?CarbonInterface $today = null): array
    {
        $targetDay = ($today ?? Carbon::today())->startOfDay();
        $validation = $this->validateStreak($user, $targetDay);
        $freshUser = $validation['user'];

        $todayLog = DailyLog::query()
            ->where('user_id', $freshUser->id)
            ->whereDate('activity_date', $targetDay->toDateString())
            ->first();

        $weeklyLogs = DailyLog::query()
            ->where('user_id', $freshUser->id)
            ->whereDate('activity_date', '>=', $targetDay->copy()->subDays(6)->toDateString())
            ->whereDate('activity_date', '<=', $targetDay->toDateString())
            ->orderBy('activity_date')
            ->get()
            ->map(fn (DailyLog $log): array => [
                'activity_date' => $log->activity_date->toDateString(),
                'xp_earned' => $log->xp_earned,
                'lessons_completed' => $log->lessons_completed,
                'goal_met' => $log->goal_met,
            ])
            ->values()
            ->all();

        return [
            'total_xp' => $freshUser->total_xp,
            'daily_xp_earned' => $todayLog?->xp_earned ?? 0,
            'daily_goal_xp' => $freshUser->daily_goal_xp,
            'daily_goal_met' => $todayLog?->goal_met ?? false,
            'lessons_completed_today' => $todayLog?->lessons_completed ?? 0,
            'current_streak' => $freshUser->current_streak,
            'longest_streak' => $freshUser->longest_streak,
            'streak_freezes' => $freshUser->streak_freezes,
            'last_activity_date' => $freshUser->last_activity_date?->toDateString(),
            'freezes_consumed' => $validation['freezes_consumed'],
            'streak_broken' => $validation['streak_broken'],
            'weekly_logs' => $weeklyLogs,
        ];
    }

    /**
     * Validate missed days between last_activity_date and $targetDay, consuming freezes if sufficient.
     *
     * @return array{user: User, freezes_consumed: int, streak_broken: bool}
     */
    private function applyStreakValidation(User $user, CarbonInterface $targetDay): array
    {
        if (! $user->last_activity_date || $user->current_streak === 0) {
            return [
                'user' => $user,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $lastActive = $user->last_activity_date->copy()->startOfDay();
        if ($lastActive->greaterThanOrEqualTo($targetDay)) {
            return [
                'user' => $user,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $daysSinceLastActivity = (int) $lastActive->diffInDays($targetDay);
        if ($daysSinceLastActivity <= 1) {
            return [
                'user' => $user,
                'freezes_consumed' => 0,
                'streak_broken' => false,
            ];
        }

        $missedDays = $daysSinceLastActivity - 1;

        if ($user->streak_freezes >= $missedDays) {
            $yesterday = $targetDay->copy()->subDay();
            $user->streak_freezes -= $missedDays;
            // Advance last_activity_date to yesterday so repeated checks today do not re-consume freezes.
            $user->last_activity_date = $yesterday->toDateString();
            $user->save();

            return [
                'user' => $user,
                'freezes_consumed' => $missedDays,
                'streak_broken' => false,
            ];
        }

        $user->current_streak = 0;
        $user->save();

        return [
            'user' => $user,
            'freezes_consumed' => 0,
            'streak_broken' => true,
        ];
    }

    private function recordLessonProgress(
        User $user,
        Lesson $lesson,
        int $scorePercentage,
        bool $passed,
        CarbonInterface $targetDay,
    ): UserLessonProgress {
        $progress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->lockForUpdate()
            ->first();

        if (! $progress) {
            $progress = new UserLessonProgress([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'status' => LessonStatus::Unlocked,
                'score_percentage' => 0,
                'attempts' => 0,
            ]);
        }

        $progress->attempts += 1;
        $progress->score_percentage = $scorePercentage;

        if ($passed) {
            $progress->status = LessonStatus::Completed;
            $progress->completed_at ??= $targetDay->copy()->setTimeFrom(Carbon::now());
        } elseif ($progress->status === LessonStatus::Locked) {
            $progress->status = LessonStatus::Unlocked;
        }

        $progress->save();

        if ($passed) {
            $this->unlockNextLesson($user, $lesson);
        }

        return $progress;
    }

    private function unlockNextLesson(User $user, Lesson $completedLesson): void
    {
        $nextLesson = Lesson::query()
            ->where('module_id', $completedLesson->module_id)
            ->where('is_published', true)
            ->where('order_index', '>', $completedLesson->order_index)
            ->orderBy('order_index')
            ->first();

        if (! $nextLesson) {
            $currentModule = Module::query()->find($completedLesson->module_id);
            if ($currentModule) {
                $nextModule = Module::query()
                    ->where('is_published', true)
                    ->where('order_index', '>', $currentModule->order_index)
                    ->orderBy('order_index')
                    ->first();

                $nextLesson = $nextModule?->lessons()->where('is_published', true)->first();
            }
        }

        if (! $nextLesson) {
            return;
        }

        $nextProgress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $nextLesson->id)
            ->first();

        if (! $nextProgress) {
            UserLessonProgress::query()->create([
                'user_id' => $user->id,
                'lesson_id' => $nextLesson->id,
                'status' => LessonStatus::Unlocked,
                'score_percentage' => 0,
                'attempts' => 0,
            ]);
        } elseif ($nextProgress->status === LessonStatus::Locked) {
            $nextProgress->status = LessonStatus::Unlocked;
            $nextProgress->save();
        }
    }

    private function recordDailyLog(
        User $user,
        int $xpAwarded,
        bool $passed,
        CarbonInterface $targetDay,
    ): DailyLog {
        $dailyLog = DailyLog::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', $targetDay->toDateString())
            ->lockForUpdate()
            ->first();

        if (! $dailyLog) {
            $dailyLog = new DailyLog([
                'user_id' => $user->id,
                'activity_date' => $targetDay->toDateString(),
                'xp_earned' => 0,
                'lessons_completed' => 0,
                'goal_met' => false,
            ]);
        }

        $dailyLog->xp_earned += $xpAwarded;
        if ($passed) {
            $dailyLog->lessons_completed += 1;
        }
        $dailyLog->goal_met = $dailyLog->xp_earned >= $user->daily_goal_xp;
        $dailyLog->save();

        return $dailyLog;
    }
}
