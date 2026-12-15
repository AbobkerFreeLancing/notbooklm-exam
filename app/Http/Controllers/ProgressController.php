<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Retrieve the authenticated user's progress, daily goal status, and validated streak.
     */
    public function show(Request $request): JsonResponse
    {
        $status = $this->progressService->getStatus($request->user());

        return response()->json(['data' => $status]);
    }

    /**
     * Record a completed lesson and award XP (explicitly or summed from completed question IDs).
     */
    public function completeLesson(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'xp_earned' => ['sometimes', 'integer', 'min:0', 'max:5000'],
            'question_ids' => ['sometimes', 'array', 'min:1'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
        ]);

        $xpEarned = $validated['xp_earned'] ?? null;

        if ($xpEarned === null && isset($validated['question_ids'])) {
            $xpEarned = (int) Question::query()
                ->whereIn('id', $validated['question_ids'])
                ->sum('xp_value');
        }

        $result = $this->progressService->completeLesson(
            $request->user(),
            $xpEarned ?? ProgressService::DEFAULT_LESSON_XP,
        );

        unset($result['progress']);

        return response()->json(['data' => $result]);
    }

    /**
     * Update the authenticated user's daily XP goal.
     */
    public function updateDailyGoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'daily_goal_xp' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $progress = $this->progressService->updateDailyGoal(
            $request->user(),
            (int) $validated['daily_goal_xp'],
        );

        return response()->json([
            'data' => [
                'daily_goal_xp' => $progress->daily_goal_xp,
                'daily_xp_earned' => $progress->dailyXpForDate(),
                'daily_goal_met' => $progress->isDailyGoalMet(),
            ],
        ]);
    }

    /**
     * Grant streak freeze tokens to the authenticated user.
     */
    public function grantFreeze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'count' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);

        $progress = $this->progressService->grantStreakFreezes(
            $request->user(),
            (int) ($validated['count'] ?? 1),
        );

        return response()->json([
            'data' => [
                'streak_freezes' => $progress->streak_freezes,
            ],
        ]);
    }
}
