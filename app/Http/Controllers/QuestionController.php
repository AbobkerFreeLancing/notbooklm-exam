<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpsertQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class QuestionController extends Controller
{
    /**
     * Display a listing of questions with optional lesson and type filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $questions = Question::query()
            ->when($request->filled('lesson_id'), fn ($q) => $q->where('lesson_id', $request->integer('lesson_id')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->value()))
            ->orderBy('order_index')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15));

        return QuestionResource::collection($questions);
    }

    /**
     * Store a newly created question in storage.
     */
    public function store(UpsertQuestionRequest $request): JsonResponse
    {
        $question = Question::query()->create($request->validated());

        return (new QuestionResource($question))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified question.
     */
    public function show(Question $question): QuestionResource
    {
        return new QuestionResource($question);
    }

    /**
     * Update the specified question in storage.
     */
    public function update(UpsertQuestionRequest $request, Question $question): QuestionResource
    {
        $question->update($request->validated());

        return new QuestionResource($question->refresh());
    }

    /**
     * Remove the specified question from storage.
     */
    public function destroy(Question $question): Response
    {
        $question->delete();

        return response()->noContent();
    }
}
