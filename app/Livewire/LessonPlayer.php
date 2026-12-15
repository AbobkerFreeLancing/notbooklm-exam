<?php

namespace App\Livewire;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Term;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.lesson')]
#[Title('الدرس التفاعلي — notbooklm-exam')]
class LessonPlayer extends Component
{
    public const int REVIEW_XP_PER_CORRECT = 5;

    public ?Lesson $lesson = null;

    public bool $isReviewMode = false;

    public ?int $focusTermId = null;

    public ?string $focusTermTitle = null;

    public int $dueSummaryCount = 0;

    public int $sessionXpEarned = 0;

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

    public ?string $feedbackArabicExplanation = null;

    public ?string $feedbackHint = null;

    public bool $completed = false;

    public bool $failedOutOfHearts = false;

    /** @var array<string, mixed> */
    public array $completionSummary = [];

    public function mount(
        ?Lesson $lesson,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($user = Auth::user()) {
            $rechargedUser = $gamificationService->rechargeHearts($user);
            $this->hearts = max(0, min(GamificationService::MAX_HEARTS, $rechargedUser->hearts));
            if (! $this->isReviewMode && $this->hearts <= 0) {
                $this->failedOutOfHearts = true;
            }
        }

        if ($this->isReviewMode || ! $lesson || ! $lesson->exists) {
            $this->isReviewMode = true;
            $this->lesson = null;
            $this->loadReviewQuestions($spacedRepetitionService);

            return;
        }

        $this->lesson = $lesson->load(['module', 'questions.term']);
        $this->mapQuestions($this->lesson->questions);
    }

    public function retry(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $this->currentIndex = 0;
        $this->sessionXpEarned = 0;

        if ($user = Auth::user()) {
            $rechargedUser = $gamificationService->rechargeHearts($user);
            if ($rechargedUser->hearts <= 0) {
                $rechargedUser->hearts = GamificationService::MAX_HEARTS;
                $rechargedUser->hearts_updated_at = null;
                $rechargedUser->save();
            }
            $this->hearts = $rechargedUser->hearts;

            if ($this->isReviewMode) {
                $this->loadReviewQuestions($spacedRepetitionService);
            }
        } else {
            $this->hearts = GamificationService::MAX_HEARTS;
        }

        $this->correctCount = 0;
        $this->completed = false;
        $this->failedOutOfHearts = false;
        $this->completionSummary = [];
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

    public function checkAnswer(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($this->checked || ! isset($this->questions[$this->currentIndex])) {
            return;
        }

        $questionData = $this->questions[$this->currentIndex];
        $question = Question::query()->with('term')->findOrFail($questionData['id']);

        $submitted = $this->resolveSubmittedAnswer($questionData);
        if ($submitted === '' || $submitted === []) {
            return;
        }

        $this->isCorrect = $question->checkAnswer($submitted);
        $this->checked = true;
        $this->feedbackCorrectAnswer = $this->formatCorrectAnswer($question->correct_answer);
        $this->feedbackArabicExplanation = $question->term?->explanation ?: $question->term?->arabic_translation;
        $this->feedbackHint = $question->hint;

        $user = Auth::user();

        if ($this->isCorrect) {
            $this->correctCount++;
            if ($user && $this->isReviewMode) {
                $gamificationService->awardXp($user, self::REVIEW_XP_PER_CORRECT);
                $this->sessionXpEarned += self::REVIEW_XP_PER_CORRECT;
            }
        } elseif ($user) {
            $updatedUser = $gamificationService->loseHeart($user);
            $this->hearts = $updatedUser->hearts;
        } else {
            $this->hearts = max(0, $this->hearts - 1);
        }

        if ($user && $question->term) {
            // SM-2 performance rating: 3 = Good when answered correctly, 1 = Again on mistake
            $spacedRepetitionService->recordReview($user, $question->term, $this->isCorrect ? 3 : 1);
        }

        $this->dispatch('stats-updated');
        $this->dispatch('feedback-tone', isCorrect: $this->isCorrect);
    }

    public function nextQuestion(GamificationService $gamificationService): void
    {
        if (! $this->checked) {
            return;
        }

        if (! $this->isReviewMode && $this->hearts <= 0) {
            $this->failedOutOfHearts = true;

            return;
        }

        if ($this->currentIndex + 1 < count($this->questions)) {
            $this->currentIndex++;
            $this->resetQuestionInput();

            return;
        }

        $this->finishSession($gamificationService);
    }

    public function progressPercentage(): int
    {
        $total = count($this->questions);
        if ($total === 0) {
            return 100;
        }

        if ($this->completed) {
            return 100;
        }

        return min(100, (int) round(($this->correctCount / $total) * 100));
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

    public function render(GamificationService $gamificationService): View
    {
        $nextHeartMinutes = null;
        if ($this->failedOutOfHearts && ($user = Auth::user())) {
            $nextHeartMinutes = $gamificationService->minutesUntilNextHeart($user->fresh() ?? $user);
        }

        return view('livewire.lesson-player', [
            'currentQuestion' => $this->questions[$this->currentIndex] ?? null,
            'nextHeartMinutes' => $nextHeartMinutes,
        ]);
    }

    private function loadReviewQuestions(SpacedRepetitionService $spacedRepetitionService): void
    {
        $user = Auth::user();
        if (! $user) {
            $this->mapQuestions(collect());

            return;
        }

        if ($this->focusTermId) {
            $term = Term::query()->find($this->focusTermId);
            $this->focusTermTitle = $term?->english_term;

            $questions = $term
                ? Question::query()->with(['term', 'lesson'])->where('term_id', $term->id)->orderBy('order_index')->get()
                : collect();

            $this->dueSummaryCount = $questions->count();
            $this->mapQuestions($questions);

            return;
        }

        $allDue = $spacedRepetitionService->getDueQuestions($user, 100);
        $this->dueSummaryCount = $allDue->count();
        $this->mapQuestions($allDue->take(10));
    }

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function mapQuestions(Collection $questions): void
    {
        $this->questions = $questions->map(fn (Question $q): array => [
            'id' => $q->id,
            'term_id' => $q->term_id,
            'type' => $q->type->value,
            'prompt' => $q->prompt,
            'options' => $q->options ?? [],
            'hint' => $q->hint,
            'audio_url' => $q->audio_url ?: $q->term?->audio_url,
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
        $this->feedbackArabicExplanation = null;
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

    private function finishSession(GamificationService $gamificationService): void
    {
        $total = max(1, count($this->questions));
        $scorePercentage = (int) round(($this->correctCount / $total) * 100);
        $user = Auth::user();

        if ($user) {
            if ($this->isReviewMode) {
                $updatedUser = $gamificationService->updateStreak($user);

                $heartEarned = false;
                if ($updatedUser->hearts < GamificationService::MAX_HEARTS && $this->correctCount > 0) {
                    $updatedUser = $gamificationService->earnHeartFromReview($updatedUser);
                    $this->hearts = $updatedUser->hearts;
                    $heartEarned = true;
                }

                $this->completionSummary = [
                    'score_percentage' => $scorePercentage,
                    'passed' => true,
                    'xp_awarded' => $this->sessionXpEarned,
                    'total_xp' => $updatedUser->total_xp,
                    'current_streak' => $updatedUser->current_streak,
                    'heart_earned' => $heartEarned,
                ];
            } elseif ($this->lesson) {
                $result = $gamificationService->recordLessonCompletion($user, $this->lesson, $scorePercentage);

                $this->completionSummary = [
                    'score_percentage' => $scorePercentage,
                    'passed' => $result['passed'],
                    'xp_awarded' => $result['xp_awarded'],
                    'total_xp' => $result['total_xp'],
                    'current_streak' => $result['current_streak'],
                ];
            }

            $this->dispatch('stats-updated');
        }

        $this->completed = true;
    }
}
