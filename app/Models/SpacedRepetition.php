<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SpacedRepetition extends Model
{
    protected $fillable = [
        'user_id',
        'term_id',
        'repetitions',
        'interval',
        'ease_factor',
        'next_review_at',
        'last_reviewed_at',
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
            'next_review_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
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
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * Scope records that are due for review at or before the given timestamp.
     *
     * @param  Builder<SpacedRepetition>  $query
     * @return Builder<SpacedRepetition>
     */
    public function scopeDueForReview(Builder $query, ?CarbonInterface $at = null): Builder
    {
        return $query->where('next_review_at', '<=', $at ?? Carbon::now());
    }
}
