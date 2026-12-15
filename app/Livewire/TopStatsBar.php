<?php

namespace App\Livewire;

use App\Services\ProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class TopStatsBar extends Component
{
    public int $currentStreak = 0;

    public int $totalXp = 0;

    public int $level = 1;

    public int $hearts = 5;

    public int $dailyXpEarned = 0;

    public int $dailyGoalXp = 50;

    public bool $dailyGoalMet = false;

    public function mount(ProgressService $progressService): void
    {
        $this->refreshStats($progressService);
    }

    #[On('stats-updated')]
    public function refreshStats(ProgressService $progressService): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $status = $progressService->getStatus($user);

        $this->currentStreak = $status['current_streak'];
        $this->totalXp = $status['total_xp'];
        $this->level = $user->fresh()?->level ?? 1;
        $this->hearts = $user->fresh()?->hearts ?? 5;
        $this->dailyXpEarned = $status['daily_xp_earned'];
        $this->dailyGoalXp = max(1, $status['daily_goal_xp']);
        $this->dailyGoalMet = $status['daily_goal_met'];
    }

    public function dailyProgressPercentage(): int
    {
        return min(100, (int) round(($this->dailyXpEarned / max(1, $this->dailyGoalXp)) * 100));
    }

    public function render(): View
    {
        return view('livewire.top-stats-bar');
    }
}
