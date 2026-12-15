<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Retrieve the authenticated user's gamification progress, daily goal status, and weekly logs.
     */
    public function show(Request $request): JsonResponse
    {
        $status = $this->progressService->getStatus($request->user());

        return response()->json(['data' => $status]);
    }

    /**
     * Record a lesson attempt/completion, award lesson XP, unlock next lesson, and update daily logs & streaks.
     */
    public function completeLesson(Request $request, Lesson $lesson): JsonResponse
    {
        $validated = $request->validate([
            'score_percentage' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $result = $this->progressService->completeLesson(
            $request->user(),
            $lesson,
            (int) $validated['score_percentage'],
        );

        return response()->json([
            'data' => [
                'lesson_id' => $lesson->id,
                'status' => $result['lesson_progress']->status->value,
                'score_percentage' => $result['lesson_progress']->score_percentage,
                'attempts' => $result['lesson_progress']->attempts,
                'passed' => $result['passed'],
                'xp_awarded' => $result['xp_awarded'],
                'total_xp' => $result['total_xp'],
                'daily_xp_earned' => $result['daily_xp_earned'],
                'daily_goal_xp' => $result['daily_goal_xp'],
                'daily_goal_met' => $result['daily_goal_met'],
                'current_streak' => $result['current_streak'],
                'longest_streak' => $result['longest_streak'],
                'streak_freezes' => $result['streak_freezes'],
                'freezes_consumed' => $result['freezes_consumed'],
                'streak_broken' => $result['streak_broken'],
            ],
        ]);
    }

    /**
     * Update the authenticated user's daily XP goal.
     */
    public function updateDailyGoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'daily_goal_xp' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $user = $this->progressService->updateDailyGoal(
            $request->user(),
            (int) $validated['daily_goal_xp'],
        );

        return response()->json([
            'data' => [
                'daily_goal_xp' => $user->daily_goal_xp,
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

        $user = $this->progressService->grantStreakFreezes(
            $request->user(),
            (int) ($validated['count'] ?? 1),
        );

        return response()->json([
            'data' => [
                'streak_freezes' => $user->streak_freezes,
            ],
        ]);
    }
}
