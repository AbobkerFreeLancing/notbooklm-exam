<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GamificationService
{
    public const int MAX_HEARTS = 5;

    public const int HEART_RECHARGE_MINUTES = 120;

    public const int XP_PER_LEVEL = 100;

    public const int STREAK_FREEZE_COST = 50;

    public const int EXTRA_HINT_XP_COST = 15;

    public function __construct(
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Award XP points to the user, update today's DailyLog, and recalculate their level.
     */
    public function awardXp(User $user, int $points, ?CarbonInterface $today = null): User
    {
        if ($points < 0) {
            throw new InvalidArgumentException('XP points cannot be negative.');
        }

        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $points, $targetDay): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $lockedUser->total_xp += $points;
            $lockedUser->level = max(1, 1 + intdiv($lockedUser->total_xp, self::XP_PER_LEVEL));
            $lockedUser->save();

            $dailyLog = DailyLog::query()
                ->where('user_id', $lockedUser->id)
                ->whereDate('activity_date', $targetDay->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $dailyLog) {
                $dailyLog = new DailyLog([
                    'user_id' => $lockedUser->id,
                    'activity_date' => $targetDay->toDateString(),
                    'xp_earned' => 0,
                    'lessons_completed' => 0,
                    'goal_met' => false,
                ]);
            }

            $dailyLog->xp_earned += $points;
            $dailyLog->goal_met = $dailyLog->xp_earned >= $lockedUser->daily_goal_xp;
            $dailyLog->save();

            return $lockedUser;
        });
    }

    /**
     * Update the user's learning streak for an activity on the given day,
     * consuming streak_freezes if days were missed, or resetting to 1 otherwise.
     */
    public function updateStreak(User $user, ?CarbonInterface $today = null): User
    {
        $targetDay = ($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($user, $targetDay): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->last_activity_date) {
                $lockedUser->current_streak = 1;
            } else {
                $lastActive = $lockedUser->last_activity_date->copy()->startOfDay();

                if ($lastActive->isSameDay($targetDay)) {
                    $lockedUser->current_streak = max(1, $lockedUser->current_streak);
                } elseif ($lastActive->greaterThan($targetDay)) {
                    // Do not alter streak if validating an earlier date than last recorded activity.
                    return $lockedUser;
                } else {
                    $daysSinceLastActivity = (int) $lastActive->diffInDays($targetDay);

                    if ($daysSinceLastActivity === 1) {
                        $lockedUser->current_streak = max(1, $lockedUser->current_streak + 1);
                    } else {
                        $missedDays = $daysSinceLastActivity - 1;

                        if ($lockedUser->streak_freezes >= $missedDays) {
                            $lockedUser->streak_freezes -= $missedDays;
                            $lockedUser->current_streak = max(1, $lockedUser->current_streak + 1);
                        } else {
                            $lockedUser->current_streak = 1;
                        }
                    }
                }
            }

            $lockedUser->longest_streak = max($lockedUser->longest_streak, $lockedUser->current_streak);
            $lockedUser->last_activity_date = $targetDay->toDateString();
            $lockedUser->save();

            return $lockedUser;
        });
    }

    /**
     * Recharge hearts automatically based on elapsed time (1 heart per 2 hours, max 5).
     */
    public function rechargeHearts(User $user, ?CarbonInterface $now = null): User
    {
        $currentTime = ($now ?? Carbon::now())->toImmutable();

        return DB::transaction(function () use ($user, $currentTime): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            return $this->applyHeartRecharge($lockedUser, $currentTime);
        });
    }

    /**
     * Deduct 1 heart on a wrong answer after applying any pending time-based recharges.
     */
    public function loseHeart(User $user, ?CarbonInterface $now = null): User
    {
        $currentTime = ($now ?? Carbon::now())->toImmutable();

        return DB::transaction(function () use ($user, $currentTime): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->applyHeartRecharge($lockedUser, $currentTime);

            if ($lockedUser->hearts > 0) {
                $wasFull = $lockedUser->hearts >= self::MAX_HEARTS;
                $lockedUser->hearts -= 1;

                if ($wasFull || ! $lockedUser->hearts_updated_at) {
                    $lockedUser->hearts_updated_at = $currentTime;
                }

                $lockedUser->save();
            }

            return $lockedUser;
        });
    }

    /**
     * Purchase 1 Streak Freeze token by spending XP points.
     */
    public function purchaseStreakFreeze(User $user, int $cost = self::STREAK_FREEZE_COST): User
    {
        if ($cost < 1) {
            throw new InvalidArgumentException('Streak freeze cost must be positive.');
        }

        return DB::transaction(function () use ($user, $cost): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->total_xp < $cost) {
                throw new InvalidArgumentException("تحتاج إلى {$cost} XP على الأقل لشراء تجميد السلسلة.");
            }

            $lockedUser->total_xp -= $cost;
            $lockedUser->level = max(1, 1 + intdiv($lockedUser->total_xp, self::XP_PER_LEVEL));
            $lockedUser->streak_freezes += 1;
            $lockedUser->save();

            return $lockedUser;
        });
    }

    /**
     * Spend XP points to unlock an extra in-lesson hint when free hints are exhausted.
     */
    public function spendXpForHint(User $user, int $cost = self::EXTRA_HINT_XP_COST): User
    {
        if ($cost < 1) {
            throw new InvalidArgumentException('Hint cost must be positive.');
        }

        return DB::transaction(function () use ($user, $cost): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->total_xp < $cost) {
                throw new InvalidArgumentException("تحتاج إلى {$cost} XP على الأقل لاستبدال تلميح إضافي.");
            }

            $lockedUser->total_xp -= $cost;
            $lockedUser->level = max(1, 1 + intdiv($lockedUser->total_xp, self::XP_PER_LEVEL));
            $lockedUser->save();

            return $lockedUser;
        });
    }

    /**
     * Award +1 heart (up to MAX_HEARTS) when a user completes a smart review session.
     */
    public function earnHeartFromReview(User $user, ?CarbonInterface $now = null): User
    {
        $currentTime = ($now ?? Carbon::now())->toImmutable();

        return DB::transaction(function () use ($user, $currentTime): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->applyHeartRecharge($lockedUser, $currentTime);

            if ($lockedUser->hearts < self::MAX_HEARTS) {
                $lockedUser->hearts += 1;
                if ($lockedUser->hearts >= self::MAX_HEARTS) {
                    $lockedUser->hearts_updated_at = null;
                }
                $lockedUser->save();
            }

            return $lockedUser;
        });
    }

    /**
     * Calculate remaining minutes until the next heart recharges, or null if hearts are full.
     */
    public function minutesUntilNextHeart(User $user, ?CarbonInterface $now = null): ?int
    {
        if ($user->hearts >= self::MAX_HEARTS) {
            return null;
        }

        if (! $user->hearts_updated_at) {
            return self::HEART_RECHARGE_MINUTES;
        }

        $currentTime = ($now ?? Carbon::now())->toImmutable();
        if ($user->hearts_updated_at->greaterThanOrEqualTo($currentTime)) {
            return self::HEART_RECHARGE_MINUTES;
        }

        $elapsed = (int) $user->hearts_updated_at->diffInMinutes($currentTime);
        $remainder = $elapsed % self::HEART_RECHARGE_MINUTES;

        return max(1, self::HEART_RECHARGE_MINUTES - $remainder);
    }

    /**
     * Record a lesson completion, award XP, update daily logs & streaks,
     * and unlock the next lesson when the score meets the 70% threshold.
     *
     * @return array<string, mixed>
     */
    public function recordLessonCompletion(
        User $user,
        Lesson $lesson,
        int $scorePercentage,
        ?CarbonInterface $today = null,
    ): array {
        return $this->progressService->completeLesson($user, $lesson, $scorePercentage, $today);
    }

    private function applyHeartRecharge(User $user, CarbonInterface $currentTime): User
    {
        if ($user->hearts >= self::MAX_HEARTS) {
            if ($user->hearts_updated_at !== null) {
                $user->hearts_updated_at = null;
                $user->save();
            }

            return $user;
        }

        if (! $user->hearts_updated_at) {
            $user->hearts_updated_at = $currentTime;
            $user->save();

            return $user;
        }

        if ($user->hearts_updated_at->greaterThanOrEqualTo($currentTime)) {
            return $user;
        }

        $elapsedMinutes = (int) $user->hearts_updated_at->diffInMinutes($currentTime);
        $recharged = intdiv($elapsedMinutes, self::HEART_RECHARGE_MINUTES);

        if ($recharged > 0) {
            $newHearts = min(self::MAX_HEARTS, $user->hearts + $recharged);
            $user->hearts = $newHearts;
            $user->hearts_updated_at = $newHearts >= self::MAX_HEARTS
                ? null
                : $user->hearts_updated_at->copy()->addMinutes($recharged * self::HEART_RECHARGE_MINUTES);
            $user->save();
        }

        return $user;
    }
}
