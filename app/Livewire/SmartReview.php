<?php

namespace App\Livewire;

use App\Models\Lesson;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('layouts.lesson')]
#[Title('المراجعة الذكية — notbooklm-exam')]
class SmartReview extends LessonPlayer
{
    #[Url(as: 'term')]
    public ?int $focusTermId = null;

    public function mount(
        ?Lesson $lesson,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $this->isReviewMode = true;

        parent::mount(null, $gamificationService, $spacedRepetitionService);
    }
}
