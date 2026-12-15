<?php

namespace App\Livewire;

use App\Models\Lesson;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.lesson')]
#[Title('المراجعة الذكية — DataLingo')]
class SmartReview extends LessonPlayer
{
    public function mount(
        ?Lesson $lesson,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $this->isReviewMode = true;

        parent::mount(null, $gamificationService, $spacedRepetitionService);
    }
}
