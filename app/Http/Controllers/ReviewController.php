<?php

namespace App\Http\Controllers;

use App\Enums\ReviewRating;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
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
     * List questions due for review (plus unseen questions) for the authenticated user.
     */
    public function due(Request $request): AnonymousResourceCollection
    {
        $limit = max(1, min(100, $request->integer('limit', 20)));
        $questions = $this->spacedRepetitionService->dueQuestions($request->user(), $limit);

        return QuestionResource::collection($questions);
    }

    /**
     * Submit an answer check and SM-2 performance rating (again, hard, good, easy) for a question.
     */
    public function submit(Request $request, Question $question): JsonResponse
    {
        $validated = $request->validate([
            'rating' => ['required', Rule::enum(ReviewRating::class)],
            'answer' => ['sometimes'],
        ]);

        $rating = ReviewRating::from($validated['rating']);
        $card = $this->spacedRepetitionService->recordReview($request->user(), $question, $rating);

        $response = [
            'question_id' => $question->id,
            'rating' => $card->last_rating?->value,
            'repetitions' => $card->repetitions,
            'interval' => $card->interval,
            'ease_factor' => $card->ease_factor,
            'lapses' => $card->lapses,
            'last_reviewed_at' => $card->last_reviewed_at?->toIso8601String(),
            'next_review_at' => $card->next_review_at?->toIso8601String(),
        ];

        if ($request->has('answer')) {
            $response['is_correct'] = $question->checkAnswer($request->input('answer'));
        }

        return response()->json(['data' => $response]);
    }
}
