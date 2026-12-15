<?php

namespace App\Http\Controllers;

use App\Http\Resources\QuestionResource;
use App\Models\Lesson;
use Illuminate\Http\JsonResponse;

class LessonController extends Controller
{
    /**
     * Show a lesson with its ordered interactive questions.
     */
    public function show(Lesson $lesson): JsonResponse
    {
        $lesson->load(['module', 'questions']);

        return response()->json([
            'data' => [
                'id' => $lesson->id,
                'module_id' => $lesson->module_id,
                'title' => $lesson->title,
                'title_ar' => $lesson->title_ar,
                'order_index' => $lesson->order_index,
                'xp_reward' => $lesson->xp_reward,
                'questions' => QuestionResource::collection($lesson->questions)->resolve(),
            ],
        ]);
    }
}
