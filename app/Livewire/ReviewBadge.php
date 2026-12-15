<?php

namespace App\Livewire;

use App\Models\SpacedRepetition;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ReviewBadge extends Component
{
    public int $dueCount = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('stats-updated')]
    public function refreshCount(): void
    {
        $userId = Auth::id();
        $this->dueCount = $userId
            ? SpacedRepetition::query()->where('user_id', $userId)->dueForReview()->count()
            : 0;
    }

    public function render(): View
    {
        return view('livewire.review-badge');
    }
}
