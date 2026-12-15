<?php

namespace App\Livewire;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Question;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.lesson')]
#[Title('الدرس التفاعلي — DataLingo')]
class LessonPlayer extends Component
{
    public Lesson $lesson;

    /** @var array<int, array<string, mixed>> */
    public array $questions = [];

    public int $currentIndex = 0;

    public int $hearts = 5;

    public int $correctCount = 0;

    public string $selectedAnswer = '';

    /** @var array<int, int> */
    public array $selectedWordIndices = [];

    public bool $checked = false;

    public bool $isCorrect = false;

    public string $feedbackCorrectAnswer = '';

    public ?string $feedbackHint = null;

    public bool $completed = false;

    public bool $failedOutOfHearts = false;

    /** @var array<string, mixed> */
    public array $completionSummary = [];

    /** @var array<int, bool> */
    public array $questionResults = [];

    public function mount(Lesson $lesson, GamificationService $gamificationService): void
    {
        $this->lesson = $lesson->load(['module', 'questions.term']);

        if ($user = Auth::user()) {
            $rechargedUser = $gamificationService->rechargeHearts($user);
            $this->hearts = max(0, min(GamificationService::MAX_HEARTS, $rechargedUser->hearts));
            if ($this->hearts <= 0) {
                $this->failedOutOfHearts = true;
            }
        }

        $this->loadQuestions();
    }

    public function retry(GamificationService $gamificationService): void
    {
        $this->currentIndex = 0;
        if ($user = Auth::user()) {
            $rechargedUser = $gamificationService->rechargeHearts($user);
            if ($rechargedUser->hearts <= 0) {
                $rechargedUser->hearts = GamificationService::MAX_HEARTS;
                $rechargedUser->hearts_updated_at = null;
                $rechargedUser->save();
            }
            $this->hearts = $rechargedUser->hearts;
        } else {
            $this->hearts = GamificationService::MAX_HEARTS;
        }
        $this->correctCount = 0;
        $this->completed = false;
        $this->failedOutOfHearts = false;
        $this->completionSummary = [];
        $this->questionResults = [];
        $this->resetQuestionInput();
    }

    public function selectOption(string $option): void
    {
        if ($this->checked) {
            return;
        }

        $this->selectedAnswer = $option;
    }

    public function addWordFromBank(int $optionIndex): void
    {
        if ($this->checked || in_array($optionIndex, $this->selectedWordIndices, true)) {
            return;
        }

        $this->selectedWordIndices[] = $optionIndex;
    }

    public function removeWordFromAnswer(int $position): void
    {
        if ($this->checked || ! isset($this->selectedWordIndices[$position])) {
            return;
        }

        array_splice($this->selectedWordIndices, $position, 1);
    }

    public function checkAnswer(GamificationService $gamificationService): void
    {
        if ($this->checked || ! isset($this->questions[$this->currentIndex])) {
            return;
        }

        $questionData = $this->questions[$this->currentIndex];
        $question = Question::query()->findOrFail($questionData['id']);

        $submitted = $this->resolveSubmittedAnswer($questionData);
        if ($submitted === '' || $submitted === []) {
            return;
        }

        $this->isCorrect = $question->checkAnswer($submitted);
        $this->checked = true;
        $this->feedbackCorrectAnswer = $this->formatCorrectAnswer($question->correct_answer);
        $this->feedbackHint = $question->hint;
        $this->questionResults[$question->id] = $this->isCorrect;

        if ($this->isCorrect) {
            $this->correctCount++;
        } else {
            if ($user = Auth::user()) {
                $updatedUser = $gamificationService->loseHeart($user);
                $this->hearts = $updatedUser->hearts;
            } else {
                $this->hearts = max(0, $this->hearts - 1);
            }
        }

        $this->dispatch('feedback-tone', isCorrect: $this->isCorrect);
    }

    public function nextQuestion(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if (! $this->checked) {
            return;
        }

        if ($this->hearts <= 0) {
            $this->failedOutOfHearts = true;

            return;
        }

        if ($this->currentIndex + 1 < count($this->questions)) {
            $this->currentIndex++;
            $this->resetQuestionInput();

            return;
        }

        $this->finishLesson($gamificationService, $spacedRepetitionService);
    }

    public function progressPercentage(): int
    {
        $total = count($this->questions);
        if ($total === 0) {
            return 100;
        }

        $completedSteps = $this->completed ? $total : ($this->currentIndex + ($this->checked ? 1 : 0));

        return min(100, (int) round(($completedSteps / $total) * 100));
    }

    public function canCheck(): bool
    {
        $question = $this->questions[$this->currentIndex] ?? null;
        if (! $question || $this->checked) {
            return false;
        }

        if ($question['type'] === QuestionType::Translation->value && ! empty($question['options'])) {
            return count($this->selectedWordIndices) > 0;
        }

        return trim($this->selectedAnswer) !== '';
    }

    public function render(): View
    {
        return view('livewire.lesson-player', [
            'currentQuestion' => $this->questions[$this->currentIndex] ?? null,
        ]);
    }

    private function loadQuestions(): void
    {
        $this->questions = $this->lesson->questions->map(fn (Question $q): array => [
            'id' => $q->id,
            'term_id' => $q->term_id,
            'type' => $q->type->value,
            'prompt' => $q->prompt,
            'options' => $q->options ?? [],
            'hint' => $q->hint,
            'audio_url' => $q->audio_url,
            'english_term' => $q->term?->english_term,
        ])->values()->all();
    }

    private function resetQuestionInput(): void
    {
        $this->selectedAnswer = '';
        $this->selectedWordIndices = [];
        $this->checked = false;
        $this->isCorrect = false;
        $this->feedbackCorrectAnswer = '';
        $this->feedbackHint = null;
    }

    /**
     * @param  array<string, mixed>  $questionData
     */
    private function resolveSubmittedAnswer(array $questionData): string|array
    {
        if ($questionData['type'] === QuestionType::Translation->value && ! empty($questionData['options'])) {
            $words = array_map(
                fn (int $idx): string => (string) ($questionData['options'][$idx] ?? ''),
                $this->selectedWordIndices,
            );

            return trim(implode(' ', array_filter($words, fn (string $w): bool => $w !== '')));
        }

        return trim($this->selectedAnswer);
    }

    private function formatCorrectAnswer(string $raw): string
    {
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? implode(' ', $decoded) : $raw;
    }

    private function finishLesson(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $total = max(1, count($this->questions));
        $scorePercentage = (int) round(($this->correctCount / $total) * 100);
        $user = Auth::user();

        if ($user) {
            $result = $gamificationService->recordLessonCompletion($user, $this->lesson, $scorePercentage);

            foreach ($this->lesson->questions as $question) {
                if ($question->term) {
                    $quality = ($this->questionResults[$question->id] ?? false) ? 4 : 1;
                    $spacedRepetitionService->recordQuality($user, $question->term, $quality);
                }
            }

            $this->completionSummary = [
                'score_percentage' => $scorePercentage,
                'passed' => $result['passed'],
                'xp_awarded' => $result['xp_awarded'],
                'total_xp' => $result['total_xp'],
                'current_streak' => $result['current_streak'],
                'daily_goal_met' => $result['daily_goal_met'],
            ];

            $this->dispatch('stats-updated');
        }

        $this->completed = true;
    }
}
