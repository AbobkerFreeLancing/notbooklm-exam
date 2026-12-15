<?php

namespace App\Models;

use App\Enums\ReviewRating;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SpacedRepetition extends Model
{
    protected $fillable = [
        'user_id',
        'question_id',
        'repetitions',
        'interval',
        'ease_factor',
        'lapses',
        'last_rating',
        'last_reviewed_at',
        'next_review_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'repetitions' => 'integer',
            'interval' => 'integer',
            'ease_factor' => 'float',
            'lapses' => 'integer',
            'last_rating' => ReviewRating::class,
            'last_reviewed_at' => 'datetime',
            'next_review_at' => 'datetime',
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
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Scope cards that are currently due for review.
     *
     * @param  Builder<SpacedRepetition>  $query
     * @return Builder<SpacedRepetition>
     */
    public function scopeDueForReview(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $timestamp = $at ?? Carbon::now();

        return $query->where(function (Builder $q) use ($timestamp): void {
            $q->whereNull('next_review_at')
                ->orWhere('next_review_at', '<=', $timestamp);
        });
    }
}
