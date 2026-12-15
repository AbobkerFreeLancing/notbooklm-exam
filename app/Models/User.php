<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'total_xp',
    'level',
    'current_streak',
    'longest_streak',
    'streak_freezes',
    'last_activity_date',
    'daily_goal_xp',
    'hearts',
    'hearts_updated_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'total_xp' => 'integer',
            'level' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'streak_freezes' => 'integer',
            'last_activity_date' => 'date',
            'daily_goal_xp' => 'integer',
            'hearts' => 'integer',
            'hearts_updated_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<UserLessonProgress, $this>
     */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(UserLessonProgress::class);
    }

    /**
     * @return HasMany<SpacedRepetition, $this>
     */
    public function spacedRepetitions(): HasMany
    {
        return $this->hasMany(SpacedRepetition::class);
    }

    /**
     * @return HasMany<DailyLog, $this>
     */
    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    /**
     * @return HasMany<UserQuestionHistory, $this>
     */
    public function questionHistories(): HasMany
    {
        return $this->hasMany(UserQuestionHistory::class);
    }
}
