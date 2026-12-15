<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\User;
use Carbon\CarbonInterface;

class GamificationService
{
    public function __construct(
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Record a lesson completion, award XP, update daily logs & streaks,
     * and unlock the next lesson when the score meets the 70% threshold.
     *
     * @return array<string, mixed>
     */
    public function recordLessonCompletion(
        User $user,
        Lesson $lesson,
        int $scorePercentage,
        ?CarbonInterface $today = null,
    ): array {
        return $this->progressService->completeLesson($user, $lesson, $scorePercentage, $today);
    }
}
