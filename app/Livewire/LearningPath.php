<?php

namespace App\Livewire;

use App\Enums\LessonStatus;
use App\Models\Module;
use App\Models\UserLessonProgress;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المسار التعليمي — notbooklm-exam')]
class LearningPath extends Component
{
    public function render(SpacedRepetitionService $spacedRepetitionService): View
    {
        $user = Auth::user();
        $dueQuestionsCount = $user
            ? $spacedRepetitionService->getDueQuestions($user, 100)->count()
            : 0;

        $modules = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->withCount('terms')
            ->with(['lessons' => fn ($q) => $q->where('is_published', true)->withCount('questions')->orderBy('order_index')])
            ->get();

        $progressMap = $user
            ? UserLessonProgress::query()
                ->where('user_id', $user->id)
                ->get()
                ->keyBy('lesson_id')
            : collect();

        $firstLessonId = $modules->first()?->lessons->first()?->id;

        if ($user && $firstLessonId && $progressMap->isEmpty()) {
            $unlockedFirst = UserLessonProgress::query()->create([
                'user_id' => $user->id,
                'lesson_id' => $firstLessonId,
                'status' => LessonStatus::Unlocked,
                'score_percentage' => 0,
                'attempts' => 0,
            ]);
            $progressMap->put($firstLessonId, $unlockedFirst);
        }

        $lessonStates = [];
        foreach ($modules as $module) {
            foreach ($module->lessons as $lesson) {
                /** @var UserLessonProgress|null $progress */
                $progress = $progressMap->get($lesson->id);
                $status = $progress?->status ?? ($lesson->id === $firstLessonId ? LessonStatus::Unlocked : LessonStatus::Locked);

                $lessonStates[$lesson->id] = [
                    'status' => $status->value,
                    'score' => $progress?->score_percentage ?? 0,
                ];
            }
        }

        return view('livewire.learning-path', [
            'modules' => $modules,
            'lessonStates' => $lessonStates,
            'dueQuestionsCount' => $dueQuestionsCount,
        ]);
    }
}
