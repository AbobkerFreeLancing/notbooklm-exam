<?php

namespace App\Http\Controllers;

use App\Enums\ReviewRating;
use App\Http\Resources\TermResource;
use App\Models\Question;
use App\Models\Term;
use App\Services\SpacedRepetitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public function __construct(
        private readonly SpacedRepetitionService $spacedRepetitionService,
    ) {}

    /**
     * List terms due for spaced repetition review (plus unseen terms) for the authenticated user.
     */
    public function due(Request $request): AnonymousResourceCollection
    {
        $limit = max(1, min(100, $request->integer('limit', 20)));
        $terms = $this->spacedRepetitionService->dueTerms($request->user(), $limit);

        return TermResource::collection($terms);
    }

    /**
     * Record an SM-2 performance rating (again, hard, good, easy) for a term,
     * optionally evaluating a submitted question answer.
     */
    public function submit(Request $request, Term $term): JsonResponse
    {
        $validated = $request->validate([
            'rating' => ['required', Rule::enum(ReviewRating::class)],
            'question_id' => ['sometimes', 'integer', 'exists:questions,id'],
            'answer' => ['sometimes'],
        ]);

        $rating = ReviewRating::from($validated['rating']);
        $card = $this->spacedRepetitionService->recordReview($request->user(), $term, $rating);

        $response = [
            'term_id' => $term->id,
            'rating' => $rating->value,
            'repetitions' => $card->repetitions,
            'interval' => $card->interval,
            'ease_factor' => $card->ease_factor,
            'last_reviewed_at' => $card->last_reviewed_at?->toIso8601String(),
            'next_review_at' => $card->next_review_at?->toIso8601String(),
        ];

        if (isset($validated['question_id']) && $request->has('answer')) {
            $question = Question::query()->findOrFail($validated['question_id']);
            $response['is_correct'] = $question->checkAnswer($request->input('answer'));
        }

        return response()->json(['data' => $response]);
    }
}
