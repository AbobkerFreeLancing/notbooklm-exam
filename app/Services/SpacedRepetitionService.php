<?php

namespace App\Services;

use App\Enums\ReviewRating;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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
     *     lapses: int,
     *     next_review_at: CarbonInterface
     * }
     */
    public function calculateNextState(
        int $repetitions,
        int $interval,
        float $easeFactor,
        int $lapses,
        ReviewRating $rating,
        ?CarbonInterface $now = null,
    ): array {
        $reviewedAt = ($now ?? Carbon::now())->toImmutable();
        $nextEaseFactor = $this->calculateEaseFactor($easeFactor, $rating->quality());

        if ($rating === ReviewRating::Again) {
            return [
                'repetitions' => 0,
                'interval' => 0,
                'ease_factor' => $nextEaseFactor,
                'lapses' => $lapses + 1,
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
            'lapses' => $lapses,
            'next_review_at' => $reviewedAt->addDays($nextInterval),
        ];
    }

    /**
     * Record a user's review rating for a question and update its next review timestamp.
     */
    public function recordReview(
        User $user,
        Question $question,
        ReviewRating $rating,
        ?CarbonInterface $now = null,
    ): SpacedRepetition {
        $reviewedAt = ($now ?? Carbon::now())->toImmutable();

        return DB::transaction(function () use ($user, $question, $rating, $reviewedAt): SpacedRepetition {
            $card = SpacedRepetition::query()
                ->where('user_id', $user->id)
                ->where('question_id', $question->id)
                ->lockForUpdate()
                ->first();

            if (! $card) {
                $card = new SpacedRepetition([
                    'user_id' => $user->id,
                    'question_id' => $question->id,
                    'repetitions' => 0,
                    'interval' => 0,
                    'ease_factor' => self::DEFAULT_EASE_FACTOR,
                    'lapses' => 0,
                ]);
            }

            $nextState = $this->calculateNextState(
                repetitions: (int) $card->repetitions,
                interval: (int) $card->interval,
                easeFactor: (float) ($card->ease_factor ?: self::DEFAULT_EASE_FACTOR),
                lapses: (int) $card->lapses,
                rating: $rating,
                now: $reviewedAt,
            );

            $card->fill([
                ...$nextState,
                'last_rating' => $rating,
                'last_reviewed_at' => $reviewedAt,
            ]);
            $card->save();

            return $card;
        });
    }

    /**
     * Fetch questions due for review for the user, followed by unseen questions up to $limit.
     *
     * @return Collection<int, Question>
     */
    public function dueQuestions(User $user, int $limit = 20, ?CarbonInterface $now = null): Collection
    {
        $timestamp = ($now ?? Carbon::now())->toImmutable();

        $dueQuestionIds = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->dueForReview($timestamp)
            ->orderBy('next_review_at')
            ->limit($limit)
            ->pluck('question_id');

        $dueQuestions = Question::query()
            ->whereIn('id', $dueQuestionIds)
            ->get()
            ->sortBy(fn (Question $q): int => (int) $dueQuestionIds->search($q->id))
            ->values();

        $remaining = $limit - $dueQuestions->count();
        if ($remaining <= 0) {
            return $dueQuestions;
        }

        $unseenQuestions = Question::query()
            ->whereDoesntHave('spacedRepetitions', function ($query) use ($user): void {
                $query->where('user_id', $user->id);
            })
            ->orderBy('id')
            ->limit($remaining)
            ->get();

        return $dueQuestions->concat($unseenQuestions)->values();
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
