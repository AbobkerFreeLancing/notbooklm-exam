<?php

namespace App\Services;

use App\Enums\ReviewRating;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SpacedRepetitionService
{
    public const float DEFAULT_EASE_FACTOR = 2.50;

    public const float MIN_EASE_FACTOR = 1.30;

    public const int AGAIN_DELAY_MINUTES = 10;

    /**
     * Compute the next SM-2 scheduling state for a review rating.
     *
     * @return array{
     *     repetitions: int,
     *     interval: int,
     *     ease_factor: float,
     *     next_review_at: CarbonInterface
     * }
     */
    public function calculateNextState(
        int $repetitions,
        int $interval,
        float $easeFactor,
        ReviewRating $rating,
        ?CarbonInterface $now = null,
    ): array {
        $reviewedAt = ($now ?? Carbon::now())->toImmutable();
        $nextEaseFactor = $this->calculateEaseFactor($easeFactor, $rating->quality());

        if ($rating === ReviewRating::Again) {
            return [
                'repetitions' => 0,
                'interval' => 1,
                'ease_factor' => $nextEaseFactor,
                'next_review_at' => $reviewedAt->addMinutes(self::AGAIN_DELAY_MINUTES),
            ];
        }

        $nextRepetitions = $repetitions + 1;
        $nextInterval = match ($rating) {
            ReviewRating::Hard => $repetitions === 0
                ? 1
                : max(1, (int) round($interval * 1.2)),
            ReviewRating::Good => match (true) {
                $nextRepetitions === 1 => 1,
                $nextRepetitions === 2 => 6,
                default => max(1, (int) round($interval * $nextEaseFactor)),
            },
            ReviewRating::Easy => match (true) {
                $nextRepetitions === 1 => 4,
                $nextRepetitions === 2 => 8,
                default => max(1, (int) round($interval * $nextEaseFactor * 1.3)),
            },
        };

        return [
            'repetitions' => $nextRepetitions,
            'interval' => $nextInterval,
            'ease_factor' => $nextEaseFactor,
            'next_review_at' => $reviewedAt->addDays($nextInterval),
        ];
    }

    /**
     * Record a review using an SM-2 quality score (0 to 5).
     */
    public function recordQuality(
        User $user,
        Term $term,
        int $quality,
        ?CarbonInterface $now = null,
    ): SpacedRepetition {
        if ($quality < 0 || $quality > 5) {
            throw new InvalidArgumentException('SM-2 quality must be between 0 and 5.');
        }

        $rating = match (true) {
            $quality < 3 => ReviewRating::Again,
            $quality === 3 => ReviewRating::Hard,
            $quality === 4 => ReviewRating::Good,
            default => ReviewRating::Easy,
        };

        return $this->recordReview($user, $term, $rating, $now);
    }

    /**
     * Record a user's review rating (ReviewRating enum or 1=Again, 2=Hard, 3=Good, 4=Easy)
     * for a vocabulary term and update its SM-2 schedule.
     */
    public function recordReview(
        User $user,
        Term $term,
        ReviewRating|int $rating,
        ?CarbonInterface $now = null,
    ): SpacedRepetition {
        $resolvedRating = $this->resolveRating($rating);
        $reviewedAt = ($now ?? Carbon::now())->toImmutable();

        return DB::transaction(function () use ($user, $term, $resolvedRating, $reviewedAt): SpacedRepetition {
            $card = SpacedRepetition::query()
                ->where('user_id', $user->id)
                ->where('term_id', $term->id)
                ->lockForUpdate()
                ->first();

            if (! $card) {
                $card = new SpacedRepetition([
                    'user_id' => $user->id,
                    'term_id' => $term->id,
                    'repetitions' => 0,
                    'interval' => 1,
                    'ease_factor' => self::DEFAULT_EASE_FACTOR,
                ]);
            }

            $nextState = $this->calculateNextState(
                repetitions: (int) $card->repetitions,
                interval: (int) $card->interval,
                easeFactor: (float) ($card->ease_factor ?: self::DEFAULT_EASE_FACTOR),
                rating: $resolvedRating,
                now: $reviewedAt,
            );

            $card->fill([
                ...$nextState,
                'last_reviewed_at' => $reviewedAt,
            ]);
            $card->save();

            return $card;
        });
    }

    /**
     * Fetch questions whose associated terms are currently due for SM-2 review.
     *
     * @return Collection<int, Question>
     */
    public function getDueQuestions(User $user, int $limit = 10, ?CarbonInterface $now = null): Collection
    {
        $timestamp = ($now ?? Carbon::now())->toImmutable();

        $dueTermIds = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->dueForReview($timestamp)
            ->orderBy('next_review_at')
            ->pluck('term_id');

        if ($dueTermIds->isEmpty()) {
            return new Collection;
        }

        return Question::query()
            ->with(['term', 'lesson'])
            ->whereIn('term_id', $dueTermIds)
            ->get()
            ->sortBy(fn (Question $q): int => (int) $dueTermIds->search($q->term_id))
            ->take($limit)
            ->values();
    }

    /**
     * Fetch terms due for review for the user, followed by unseen terms up to $limit.
     *
     * @return Collection<int, Term>
     */
    public function dueTerms(User $user, int $limit = 20, ?CarbonInterface $now = null): Collection
    {
        $timestamp = ($now ?? Carbon::now())->toImmutable();

        $dueTermIds = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->dueForReview($timestamp)
            ->orderBy('next_review_at')
            ->limit($limit)
            ->pluck('term_id');

        $dueTerms = Term::query()
            ->whereIn('id', $dueTermIds)
            ->get()
            ->sortBy(fn (Term $t): int => (int) $dueTermIds->search($t->id))
            ->values();

        $remaining = $limit - $dueTerms->count();
        if ($remaining <= 0) {
            return $dueTerms;
        }

        $unseenTerms = Term::query()
            ->whereDoesntHave('spacedRepetitions', function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->orderBy('id')
            ->limit($remaining)
            ->get();

        return $dueTerms->concat($unseenTerms)->values();
    }

    /**
     * Resolve either a ReviewRating enum or numeric 1-4 scale (1=Again, 2=Hard, 3=Good, 4=Easy).
     */
    private function resolveRating(ReviewRating|int $rating): ReviewRating
    {
        if ($rating instanceof ReviewRating) {
            return $rating;
        }

        return match ($rating) {
            1 => ReviewRating::Again,
            2 => ReviewRating::Hard,
            3 => ReviewRating::Good,
            4 => ReviewRating::Easy,
            default => throw new InvalidArgumentException('Rating must be between 1 (Again) and 4 (Easy).'),
        };
    }

    /**
     * SM-2 ease factor update formula clamped to MIN_EASE_FACTOR.
     */
    private function calculateEaseFactor(float $currentEaseFactor, int $quality): float
    {
        $delta = 0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02);

        return max(self::MIN_EASE_FACTOR, round($currentEaseFactor + $delta, 2));
    }
}
