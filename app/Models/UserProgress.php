<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class UserProgress extends Model
{
    protected $table = 'user_progress';

    protected $fillable = [
        'user_id',
        'total_xp',
        'daily_goal_xp',
        'daily_xp_earned',
        'lessons_completed',
        'current_streak',
        'longest_streak',
        'streak_freezes',
        'last_activity_date',
        'last_freeze_used_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_xp' => 'integer',
            'daily_goal_xp' => 'integer',
            'daily_xp_earned' => 'integer',
            'lessons_completed' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'streak_freezes' => 'integer',
            'last_activity_date' => 'date',
            'last_freeze_used_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Return XP earned for the given day (defaults to today), resetting stale days to 0.
     */
    public function dailyXpForDate(?CarbonInterface $date = null): int
    {
        $targetDate = ($date ?? Carbon::today())->startOfDay();

        if (! $this->last_activity_date || ! $this->last_activity_date->isSameDay($targetDate)) {
            return 0;
        }

        return $this->daily_xp_earned;
    }

    /**
     * Determine whether the user's daily XP goal has been met for the given day.
     */
    public function isDailyGoalMet(?CarbonInterface $date = null): bool
    {
        return $this->daily_goal_xp > 0
            && $this->dailyXpForDate($date) >= $this->daily_goal_xp;
    }
}
