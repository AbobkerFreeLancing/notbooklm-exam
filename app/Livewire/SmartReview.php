<?php

namespace App\Livewire;

use App\Enums\ReviewRating;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المراجعة الذكية — DataLingo')]
class SmartReview extends Component
{
    public bool $revealed = false;

    public int $reviewedCount = 0;

    public ?string $lastScheduledLabel = null;

    public function reveal(): void
    {
        $this->revealed = true;
    }

    public function rate(int $termId, string $ratingValue, SpacedRepetitionService $spacedRepetitionService): void
    {
        $user = Auth::user();
        $rating = ReviewRating::tryFrom($ratingValue);

        if (! $user || ! $rating) {
            return;
        }

        $term = Term::query()->findOrFail($termId);
        $card = $spacedRepetitionService->recordReview($user, $term, $rating);

        $this->reviewedCount++;
        $this->revealed = false;
        $this->lastScheduledLabel = $rating === ReviewRating::Again
            ? 'سيتم تكرار المصطلح خلال 10 دقائق'
            : "تمت الجدولة للمراجعة بعد {$card->interval} يوم";

        $this->dispatch('stats-updated');
    }

    public function render(): View
    {
        $user = Auth::user();

        $dueCards = $user
            ? SpacedRepetition::query()
                ->where('user_id', $user->id)
                ->dueForReview()
                ->with('term.module')
                ->orderBy('next_review_at')
                ->get()
            : collect();

        return view('livewire.smart-review', [
            'dueCount' => $dueCards->count(),
            'currentCard' => $dueCards->first(),
        ]);
    }
}
