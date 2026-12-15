<?php

namespace App\Livewire;

use App\Enums\LessonStatus;
use App\Models\DailyLog;
use App\Models\Module;
use App\Models\SpacedRepetition;
use App\Models\UserLessonProgress;
use App\Services\GamificationService;
use App\Services\ProgressService;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المسار التعليمي — DataLingo | notbooklm-exam')]
class LearningPath extends Component
{
    public ?string $checkpointNotice = null;

    /** @var array<int, bool> */
    public array $collapsedModules = [];

    public function toggleModuleCollapse(int $moduleId): void
    {
        if (isset($this->collapsedModules[$moduleId])) {
            unset($this->collapsedModules[$moduleId]);
        } else {
            $this->collapsedModules[$moduleId] = true;
        }
    }

    #[On('stats-updated')]
    public function refreshDashboard(): void
    {
        // Triggers re-render with updated XP, daily quests, and due counts.
    }

    public function claimCheckpointBonus(int $moduleId, GamificationService $gamificationService): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $module = Module::query()->with('lessons')->find($moduleId);
        if (! $module) {
            return;
        }

        $lessonIds = $module->lessons->pluck('id');
        $hasCompletedInModule = $lessonIds->isNotEmpty() && UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('lesson_id', $lessonIds)
            ->where('status', LessonStatus::Completed)
            ->exists();

        if (! $hasCompletedInModule) {
            $this->checkpointNotice = 'أكمل درساً واحداً على الأقل في هذه الوحدة لفتح صندوق مكافأة الامتحان (+15 XP).';

            return;
        }

        $cacheKey = $this->checkpointCacheKey($user->id, $module->id);
        if (Cache::has($cacheKey)) {
            $this->checkpointNotice = 'تم استلام مكافأة نقطة التفتيش لهذه الوحدة مسبقاً.';

            return;
        }

        Cache::forever($cacheKey, now()->toIso8601String());
        $gamificationService->awardXp($user, 15);
        $this->checkpointNotice = "أحسنت! حصلت على +15 XP مكافأة نقطة تفتيش لوحدة «{$module->title_ar}».";
        $this->dispatch('stats-updated');
    }

    public function render(
        SpacedRepetitionService $spacedRepetitionService,
        ProgressService $progressService,
    ): View {
        $user = Auth::user();
        $dueQuestionsCount = $user
            ? $spacedRepetitionService->getDueQuestions($user, 100)->count()
            : 0;

        $modules = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->withCount('terms')
            ->with([
                'notebook',
                'lessons' => fn ($q) => $q->where('is_published', true)->withCount('questions')->orderBy('order_index'),
            ])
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
        $sourceStates = [];
        $notebookStats = [];
        $totalLessonsCount = 0;
        $completedLessonsCount = 0;
        $activeLesson = null;
        $checkpointStates = [];

        foreach ($modules as $module) {
            $moduleCompleted = 0;
            $moduleLessonTotal = $module->lessons->count();

            foreach ($module->lessons as $lesson) {
                $totalLessonsCount++;
                /** @var UserLessonProgress|null $progress */
                $progress = $progressMap->get($lesson->id);
                $status = $progress?->status ?? ($lesson->id === $firstLessonId ? LessonStatus::Unlocked : LessonStatus::Locked);

                if ($status === LessonStatus::Completed) {
                    $completedLessonsCount++;
                    $moduleCompleted++;
                } elseif ($status === LessonStatus::Unlocked && ! $activeLesson) {
                    $activeLesson = $lesson;
                }

                $lessonStates[$lesson->id] = [
                    'status' => $status->value,
                    'score' => $progress?->score_percentage ?? 0,
                ];
            }

            $sourceStatus = $moduleLessonTotal > 0 && $moduleCompleted >= $moduleLessonTotal
                ? 'completed'
                : ($moduleCompleted > 0 ? 'in_progress' : 'pending');

            $sourceStates[$module->id] = [
                'status' => $sourceStatus,
                'completed' => $moduleCompleted,
                'total' => $moduleLessonTotal,
                'questions_total' => (int) $module->lessons->sum('questions_count'),
            ];

            if ($module->notebook_id) {
                if (! isset($notebookStats[$module->notebook_id])) {
                    $notebookStats[$module->notebook_id] = [
                        'sources_count' => 0,
                        'completed_sources' => 0,
                    ];
                }
                $notebookStats[$module->notebook_id]['sources_count']++;
                if ($sourceStatus === 'completed') {
                    $notebookStats[$module->notebook_id]['completed_sources']++;
                }
            }

            $claimed = $user ? Cache::has($this->checkpointCacheKey($user->id, $module->id)) : false;
            $checkpointStates[$module->id] = [
                'unlocked' => $moduleCompleted > 0,
                'claimed' => $claimed,
            ];
        }

        $statusSummary = $user ? $progressService->getStatus($user) : [
            'current_streak' => 0,
            'total_xp' => 0,
            'daily_xp_earned' => 0,
            'daily_goal_xp' => 50,
            'daily_goal_met' => false,
        ];

        $masteredTermsCount = $user
            ? SpacedRepetition::query()->where('user_id', $user->id)->where('interval', '>', 7)->count()
            : 0;

        $reviewedTodayCount = $user
            ? SpacedRepetition::query()->where('user_id', $user->id)->whereDate('last_reviewed_at', Carbon::today())->count()
            : 0;

        $lessonsTodayCount = $user
            ? (int) (DailyLog::query()->where('user_id', $user->id)->whereDate('activity_date', Carbon::today())->value('lessons_completed') ?? 0)
            : 0;

        $dailyGoalXp = max(1, (int) ($statusSummary['daily_goal_xp'] ?? 50));
        $dailyXpEarned = (int) ($statusSummary['daily_xp_earned'] ?? 0);

        $dailyQuests = [
            [
                'title' => "اجمع {$dailyGoalXp} نقطة XP اليوم",
                'current' => min($dailyXpEarned, $dailyGoalXp),
                'target' => $dailyGoalXp,
                'completed' => $dailyXpEarned >= $dailyGoalXp,
            ],
            [
                'title' => 'أكمل مرحلة امتحان واحدة اليوم',
                'current' => min($lessonsTodayCount, 1),
                'target' => 1,
                'completed' => $lessonsTodayCount >= 1,
            ],
            [
                'title' => 'راجع 3 مصطلحات بالتكرار المتباعد',
                'current' => min($reviewedTodayCount, 3),
                'target' => 3,
                'completed' => $reviewedTodayCount >= 3,
            ],
        ];

        return view('livewire.learning-path', [
            'modules' => $modules,
            'lessonStates' => $lessonStates,
            'sourceStates' => $sourceStates,
            'notebookStats' => $notebookStats,
            'checkpointStates' => $checkpointStates,
            'dueQuestionsCount' => $dueQuestionsCount,
            'activeLesson' => $activeLesson,
            'userLevel' => $user?->fresh()?->level ?? 1,
            'totalXp' => $statusSummary['total_xp'],
            'dailyXpEarned' => $dailyXpEarned,
            'dailyGoalXp' => $dailyGoalXp,
            'dailyProgressPct' => min(100, (int) round(($dailyXpEarned / $dailyGoalXp) * 100)),
            'masteredTermsCount' => $masteredTermsCount,
            'completedLessonsCount' => $completedLessonsCount,
            'totalLessonsCount' => max(1, $totalLessonsCount),
            'dailyQuests' => $dailyQuests,
        ]);
    }

    private function checkpointCacheKey(int $userId, int $moduleId): string
    {
        return "checkpoint_bonus:{$userId}:{$moduleId}";
    }
}
