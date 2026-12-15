<?php

namespace App\Livewire;

use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ReviewBadge extends Component
{
    public int $dueCount = 0;

    public function mount(SpacedRepetitionService $spacedRepetitionService): void
    {
        $this->refreshCount($spacedRepetitionService);
    }

    #[On('stats-updated')]
    public function refreshCount(SpacedRepetitionService $spacedRepetitionService): void
    {
        $user = Auth::user();
        $this->dueCount = $user
            ? $spacedRepetitionService->getDueQuestions($user, 100)->count()
            : 0;
    }

    public function render(): View
    {
        return view('livewire.review-badge');
    }
}
