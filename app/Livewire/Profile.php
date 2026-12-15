<?php

namespace App\Livewire;

use App\Enums\LessonStatus;
use App\Models\SpacedRepetition;
use App\Models\UserLessonProgress;
use App\Services\GamificationService;
use App\Services\ProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('ملفي وإحصائياتي — notbooklm-exam')]
class Profile extends Component
{
    public int $dailyGoalInput = 50;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->dailyGoalInput = $user?->daily_goal_xp ?? 50;
    }

    public function buyStreakFreeze(GamificationService $gamificationService): void
    {
        $this->reset(['statusMessage', 'errorMessage']);
        $user = Auth::user();
        if (! $user) {
            return;
        }

        try {
            $updated = $gamificationService->purchaseStreakFreeze($user);
            $this->statusMessage = "تم شراء تجميد السلسلة بنجاح! رصيدك الحالي: {$updated->streak_freezes}.";
            $this->dispatch('stats-updated');
        } catch (InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updateDailyGoal(ProgressService $progressService): void
    {
        $this->reset(['statusMessage', 'errorMessage']);

        $this->validate([
            'dailyGoalInput' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        $user = Auth::user();
        if (! $user) {
            return;
        }

        $progressService->updateDailyGoal($user, $this->dailyGoalInput);
        $this->statusMessage = "تم تحديث الهدف اليومي إلى {$this->dailyGoalInput} XP.";
        $this->dispatch('stats-updated');
    }

    public function render(ProgressService $progressService): View
    {
        $user = Auth::user();

        $status = $progressService->getStatus($user);

        $masteredTermsCount = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->where('interval', '>', 7)
            ->count();

        $lessonStats = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('attempts', '>', 0)
            ->get(['status', 'score_percentage']);

        $completedLessonsCount = $lessonStats
            ->where('status', LessonStatus::Completed)
            ->count();

        $overallAccuracy = $lessonStats->isNotEmpty()
            ? (int) round($lessonStats->avg('score_percentage'))
            : 0;

        return view('livewire.profile', [
            'user' => $user->fresh(),
            'status' => $status,
            'masteredTermsCount' => $masteredTermsCount,
            'completedLessonsCount' => $completedLessonsCount,
            'overallAccuracy' => $overallAccuracy,
            'freezeCost' => GamificationService::STREAK_FREEZE_COST,
        ]);
    }
}
