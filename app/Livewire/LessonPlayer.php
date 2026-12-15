<?php

namespace App\Livewire;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Models\UserQuestionHistory;
use App\Services\GamificationService;
use App\Services\GeminiCurriculumService;
use App\Services\SpacedRepetitionService;
use App\Services\WordDictionaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.lesson')]
#[Title('الدرس التفاعلي — notbooklm-exam')]
class LessonPlayer extends Component
{
    public const int REVIEW_XP_PER_CORRECT = 5;

    public const int INITIAL_HINTS = 3;

    public ?int $lessonId = null;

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

    public string $translationMode = 'word_bank';

    public ?int $speakingSimilarity = null;

    /** @var array<int, int> */
    public array $selectedWordIndices = [];

    public ?string $selectedLeftKey = null;

    public ?string $selectedRightKey = null;

    /** @var array<string, string> */
    public array $matchedPairs = [];

    /** @var array{left?: string, right?: string} */
    public array $matchWrongPair = [];

    public int $matchMistakes = 0;

    public int $hintsRemaining = self::INITIAL_HINTS;

    public bool $hintUsedForCurrent = false;

    public ?string $activeHintBox = null;

    public ?string $hintErrorMessage = null;

    /** @var array<int, string> */
    public array $eliminatedOptions = [];

    /** @var array{left?: string, right?: string} */
    public array $hintedMatchPair = [];

    /** @var array{word: string, translation: string, explanation: string}|null */
    public ?array $inspectedWord = null;

    public bool $checked = false;

    public bool $isCorrect = false;

    public string $feedbackCorrectAnswer = '';

    public ?string $feedbackArabicExplanation = null;

    public ?string $feedbackHint = null;

    public bool $completed = false;

    public bool $failedOutOfHearts = false;

    /** @var array<string, mixed> */
    public array $completionSummary = [];

    public ?string $freshRoundNotice = null;

    public string $selectedFocusAngle = 'exam_scenarios';

    public ?int $nextHeartMinutes = null;

    public int $deckVersion = 1;

    /** @var array<string, array{word: string, translation: string, explanation: string}> */
    public array $wordGlossaryMap = [];

    /** @var array<int, bool> */
    public array $syncedQuestionResults = [];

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
                $this->nextHeartMinutes = $gamificationService->minutesUntilNextHeart($rechargedUser);
            }
        }

        if ($this->isReviewMode || ! $lesson || ! $lesson->exists) {
            $this->isReviewMode = true;
            $this->lessonId = null;
            $this->loadReviewQuestions($spacedRepetitionService);

            return;
        }

        $lesson->load(['module', 'questions.term']);
        $this->lessonId = $lesson->id;
        $this->selectedFocusAngle = $lesson->focus_angle ?: 'exam_scenarios';

        if (! $this->failedOutOfHearts && request()->boolean('fresh')) {
            $this->generateFreshRound(app(GeminiCurriculumService::class), $gamificationService, $lesson);

            return;
        }

        $this->mapQuestions($lesson->questions);
    }

    public function generateFreshRound(
        GeminiCurriculumService $geminiService,
        GamificationService $gamificationService,
        ?Lesson $loadedLesson = null,
    ): void {
        if ($this->isReviewMode || ! $this->lessonId) {
            return;
        }

        $lesson = $loadedLesson ?? Lesson::query()->with(['module', 'questions.term'])->find($this->lessonId);
        if (! $lesson) {
            return;
        }
        $lesson->loadMissing(['module', 'questions.term']);
        $user = Auth::user();

        if ($user) {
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

        $existingQuestions = $lesson->questions()->with('term')->get();
        $excludePrompts = [];
        $seenHashes = [];

        foreach ($existingQuestions as $existingQuestion) {
            $excludePrompts[] = (string) $existingQuestion->prompt;
            $typeValue = $existingQuestion->type instanceof QuestionType
                ? $existingQuestion->type->value
                : (string) $existingQuestion->type;
            $seenHashes[] = $existingQuestion->question_hash
                ?: Question::computeHash($typeValue, (string) $existingQuestion->prompt);
        }

        if ($user) {
            $histories = UserQuestionHistory::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $lesson->id)
                ->get(['question_hash', 'prompt_preview']);

            foreach ($histories as $history) {
                $seenHashes[] = (string) $history->question_hash;
                if ($history->prompt_preview) {
                    $excludePrompts[] = (string) $history->prompt_preview;
                }
            }
        }

        $sourceText = $this->resolveLessonSourceText($lesson);
        $generated = $geminiService->generateFreshQuestions(
            sourceText: $sourceText,
            excludeQuestions: array_values(array_unique($excludePrompts)),
            seenHashes: array_values(array_unique($seenHashes)),
            difficulty: 'intermediate',
            focusAngle: $this->selectedFocusAngle ?: 'exam_scenarios',
            count: 5,
        );

        $termsByLower = [];
        foreach ($generated['terms'] as $termRow) {
            $en = trim((string) ($termRow['english_term'] ?? ''));
            $ar = trim((string) ($termRow['arabic_translation'] ?? ''));
            if ($en === '' || $ar === '') {
                continue;
            }

            $term = Term::query()->firstOrCreate(
                [
                    'module_id' => $lesson->module_id,
                    'english_term' => $en,
                ],
                [
                    'arabic_translation' => $ar,
                    'explanation' => $termRow['explanation'] ?? null,
                    'phonetic' => $termRow['phonetic'] ?? null,
                    'context_example' => $termRow['context_example'] ?? null,
                ],
            );
            $termsByLower[mb_strtolower($en, 'UTF-8')] = $term;
        }

        $nextOrder = ((int) $lesson->questions()->max('order_index')) + 1;
        $createdQuestions = collect();

        foreach ($generated['questions'] as $offset => $qRow) {
            $type = QuestionType::tryFrom((string) $qRow['type']) ?? QuestionType::MultipleChoice;
            $prompt = (string) $qRow['prompt'];
            $hash = (string) ($qRow['question_hash'] ?? Question::computeHash($type->value, $prompt));

            $englishKey = mb_strtolower(trim((string) ($qRow['english_term'] ?? '')), 'UTF-8');
            $termId = $termsByLower[$englishKey]->id
                ?? Term::query()->where('module_id', $lesson->module_id)->value('id');

            $created = Question::query()->create([
                'lesson_id' => $lesson->id,
                'term_id' => $termId,
                'type' => $type,
                'prompt' => $prompt,
                'options' => is_array($qRow['options'] ?? null) && $qRow['options'] !== [] ? array_values($qRow['options']) : null,
                'correct_answer' => (string) $qRow['correct_answer'],
                'hint' => $qRow['hint'] ?? null,
                'order_index' => $nextOrder + $offset,
                'question_hash' => $hash,
            ]);

            $created->setRelation('term', $created->term_id ? Term::query()->find($created->term_id) : null);
            $createdQuestions->push($created);
        }

        if ($createdQuestions->isNotEmpty()) {
            $this->mapQuestions($createdQuestions);
            $this->deckVersion++;
            $this->syncedQuestionResults = [];
            $this->currentIndex = 0;
            $this->correctCount = 0;
            $this->sessionXpEarned = 0;
            $this->hintsRemaining = self::INITIAL_HINTS;
            $this->completed = false;
            $this->failedOutOfHearts = false;
            $this->completionSummary = [];
            $this->resetQuestionInput();

            $engineLabel = $generated['used_gemini'] ? 'Gemini API' : 'المولّد الذكي المحلي';
            $this->freshRoundNotice = sprintf(
                'تم توليد جولة جديدة تحتوي على %d أسئلة غير مكررة (%s).',
                $createdQuestions->count(),
                $engineLabel,
            );
        }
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
        $this->syncedQuestionResults = [];
        $this->deckVersion++;
        $this->hintsRemaining = self::INITIAL_HINTS;
        $this->completed = false;
        $this->failedOutOfHearts = false;
        $this->completionSummary = [];
        $this->resetQuestionInput();
    }

    /**
     * Background non-rendering sync called after the client evaluates an answer from browser memory.
     *
     * @return array{is_correct: bool, hearts: int, xp_earned: int}
     */
    #[Renderless]
    public function syncClientAnswer(
        int $questionId,
        mixed $submittedAnswer,
        int $matchMistakes,
        bool $hintUsed,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): array {
        $question = Question::query()->with('term')->find($questionId);
        if (! $question) {
            return ['is_correct' => false, 'hearts' => $this->hearts, 'xp_earned' => $this->sessionXpEarned];
        }

        if ($hintUsed && $this->hintsRemaining > 0) {
            $this->hintsRemaining = max(0, $this->hintsRemaining - 1);
        }

        $isCorrect = $question->checkAnswer($submittedAnswer);
        $user = Auth::user();

        if (! isset($this->syncedQuestionResults[$questionId])) {
            $this->syncedQuestionResults[$questionId] = $isCorrect;
            $this->correctCount = count(array_filter($this->syncedQuestionResults));

            if ($isCorrect) {
                if ($user && $this->isReviewMode) {
                    $gamificationService->awardXp($user, self::REVIEW_XP_PER_CORRECT);
                    $this->sessionXpEarned += self::REVIEW_XP_PER_CORRECT;
                }
            } elseif ($question->type !== QuestionType::WordMatching) {
                if ($user) {
                    $this->hearts = $gamificationService->loseHeart($user)->hearts;
                } else {
                    $this->hearts = max(0, $this->hearts - 1);
                }
            }
        }

        if ($user && $question->term) {
            $rating = $question->type === QuestionType::WordMatching
                ? ($matchMistakes === 0 ? 3 : 2)
                : ($isCorrect ? 3 : 1);
            $spacedRepetitionService->recordReview($user, $question->term, $rating);
        }

        $this->recordSeenQuestion($user, $question);

        return [
            'is_correct' => $isCorrect,
            'hearts' => $this->hearts,
            'xp_earned' => $this->sessionXpEarned,
        ];
    }

    /**
     * Background non-rendering sync when a client word-matching mistake costs a heart.
     */
    #[Renderless]
    public function syncClientHeartLoss(GamificationService $gamificationService): void
    {
        if ($this->isReviewMode) {
            return;
        }

        if ($user = Auth::user()) {
            $this->hearts = $gamificationService->loseHeart($user)->hearts;
        } else {
            $this->hearts = max(0, $this->hearts - 1);
        }
    }

    /**
     * Finalize a lesson/review session evaluated instantly on the client and display official summary.
     */
    public function finalizeClientSession(int $hintsRemaining, GamificationService $gamificationService): void
    {
        $this->hintsRemaining = max(0, $hintsRemaining);

        if (! $this->isReviewMode && $this->hearts <= 0) {
            $this->failedOutOfHearts = true;
            if ($user = Auth::user()) {
                $this->nextHeartMinutes = $gamificationService->minutesUntilNextHeart($user);
            }
            $this->dispatch('stats-updated');

            return;
        }

        $this->finishSession($gamificationService);
    }

    public function selectOption(string $option): void
    {
        if ($this->checked) {
            return;
        }

        $this->selectedAnswer = $option;
    }

    public function toggleTranslationMode(): void
    {
        if ($this->checked) {
            return;
        }

        $this->translationMode = $this->translationMode === 'word_bank' ? 'typing' : 'word_bank';
        $this->selectedAnswer = '';
        $this->speakingSimilarity = null;
        $this->selectedWordIndices = [];
    }

    public function recordSpokenTranscript(
        string $transcript,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($this->checked) {
            return;
        }

        $this->selectedAnswer = trim($transcript);
        if ($this->selectedAnswer !== '') {
            $this->checkAnswer($gamificationService, $spacedRepetitionService);
        }
    }

    public function completeSelfSpeakingCheck(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $questionData = $this->questions[$this->currentIndex] ?? null;
        if (! $questionData || $this->checked) {
            return;
        }

        $question = Question::query()->find($questionData['id']);
        if (! $question) {
            return;
        }

        $this->selectedAnswer = (string) $question->correct_answer;
        $this->checkAnswer($gamificationService, $spacedRepetitionService);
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

    public function selectMatchLeft(
        string $leftText,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($this->checked || $this->failedOutOfHearts || isset($this->matchedPairs[$leftText])) {
            return;
        }

        $this->matchWrongPair = [];

        if ($this->selectedLeftKey === $leftText) {
            $this->selectedLeftKey = null;

            return;
        }

        $this->selectedLeftKey = $leftText;

        if ($this->selectedRightKey !== null) {
            $this->evaluateMatchPair($gamificationService, $spacedRepetitionService);
        }
    }

    public function selectMatchRight(
        string $rightText,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($this->checked || $this->failedOutOfHearts || in_array($rightText, $this->matchedPairs, true)) {
            return;
        }

        $this->matchWrongPair = [];

        if ($this->selectedRightKey === $rightText) {
            $this->selectedRightKey = null;

            return;
        }

        $this->selectedRightKey = $rightText;

        if ($this->selectedLeftKey !== null) {
            $this->evaluateMatchPair($gamificationService, $spacedRepetitionService);
        }
    }

    public function clearMatchError(): void
    {
        $this->matchWrongPair = [];
    }

    public function inspectWord(string $word, WordDictionaryService $dictionaryService): void
    {
        $entry = $dictionaryService->lookup($word);
        if ($entry['word'] === '') {
            return;
        }

        $this->inspectedWord = $entry;
        $this->dispatch('speak-term', text: $entry['word']);
    }

    public function closeWordPopover(): void
    {
        $this->inspectedWord = null;
    }

    public function useHint(): void
    {
        if ($this->checked || $this->failedOutOfHearts || $this->hintUsedForCurrent || $this->hintsRemaining <= 0) {
            return;
        }

        $questionData = $this->questions[$this->currentIndex] ?? null;
        if (! $questionData) {
            return;
        }

        $this->hintsRemaining--;
        $this->hintUsedForCurrent = true;
        $this->hintErrorMessage = null;

        $this->activeHintBox = $this->applyPrecomputedHint($questionData);
    }

    public function buyExtraHint(GamificationService $gamificationService): void
    {
        if ($this->hintsRemaining > 0) {
            return;
        }

        $user = Auth::user();
        if (! $user) {
            return;
        }

        try {
            $gamificationService->spendXpForHint($user);
            $this->hintsRemaining += 1;
            $this->hintErrorMessage = null;
            $this->dispatch('stats-updated');
        } catch (InvalidArgumentException $e) {
            $this->hintErrorMessage = $e->getMessage();
        }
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
        $this->speakingSimilarity = $question->type === QuestionType::Speaking
            ? $question->speechSimilarity($submitted)
            : null;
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

        $this->recordSeenQuestion($user, $question);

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
            if ($user = Auth::user()) {
                $this->nextHeartMinutes = $gamificationService->minutesUntilNextHeart($user);
            }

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

        if (in_array($question['type'], [QuestionType::Translation->value, QuestionType::Dictation->value], true)
            && ! empty($question['options'])
            && $this->translationMode === 'word_bank') {
            return count($this->selectedWordIndices) > 0;
        }

        return trim($this->selectedAnswer) !== '';
    }

    public function render(): View
    {
        return view('livewire.lesson-player', [
            'currentQuestion' => $this->questions[$this->currentIndex] ?? null,
            'nextHeartMinutes' => $this->nextHeartMinutes,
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
        $dictionary = app(WordDictionaryService::class);
        $glossaryMap = [];

        $this->questions = $questions->map(function (Question $q) use ($dictionary, &$glossaryMap): array {
            $matchPairs = [];
            $matchLeft = [];
            $matchRight = [];

            if ($q->type === QuestionType::WordMatching) {
                $decoded = json_decode((string) $q->correct_answer, true);
                if (is_array($decoded) && $decoded !== []) {
                    $matchPairs = $decoded;
                } elseif (is_array($q->options)) {
                    foreach ($q->options as $row) {
                        if (is_array($row) && isset($row['en'], $row['ar'])) {
                            $matchPairs[(string) $row['en']] = (string) $row['ar'];
                        }
                    }
                }

                $matchLeft = array_keys($matchPairs);
                $matchRight = array_values($matchPairs);
                shuffle($matchLeft);
                shuffle($matchRight);
            }

            $isEnglishPrompt = ! preg_match('/\p{Arabic}/u', $q->prompt)
                && (bool) preg_match('/[A-Za-z]/', $q->prompt);

            if ($q->type === QuestionType::FillBlank) {
                $segments = explode('___', $q->prompt);
                $promptParts = [];
                $cursor = 0;

                foreach ($segments as $segIndex => $seg) {
                    if ($segIndex > 0) {
                        $cursor += 5; // length of 'blank' in sentence_speech_text
                    }
                    $tokens = $dictionary->tokenizeForDisplay($seg);
                    foreach ($tokens as &$tok) {
                        $len = mb_strlen($tok['text'], 'UTF-8');
                        $tok['start'] = $cursor;
                        $tok['end'] = $cursor + $len;
                        $cursor += $len;
                    }
                    unset($tok);
                    $promptParts[] = $tokens;
                }

                $sentenceSpeechText = trim(str_replace('___', 'blank', $q->prompt));
            } elseif ($isEnglishPrompt) {
                $tokens = $dictionary->tokenizeForDisplay($q->prompt);
                $cursor = 0;
                foreach ($tokens as &$tok) {
                    $len = mb_strlen($tok['text'], 'UTF-8');
                    $tok['start'] = $cursor;
                    $tok['end'] = $cursor + $len;
                    $cursor += $len;
                }
                unset($tok);

                $promptParts = [$tokens];
                $sentenceSpeechText = trim($q->prompt);
            } else {
                $promptParts = $dictionary->segmentMixedText($q->prompt);
                $sentenceSpeechText = $q->term?->english_term;
                if (! $sentenceSpeechText && preg_match('/([A-Za-z][A-Za-z0-9\s\-]{2,})/u', $q->prompt, $m)) {
                    $sentenceSpeechText = trim($m[1]);
                }
            }

            if ($q->type === QuestionType::Dictation) {
                $sentenceSpeechText = trim((string) $q->correct_answer);
                $revealedTokens = $dictionary->tokenizeForDisplay($sentenceSpeechText);
            } elseif ($q->type === QuestionType::Speaking) {
                $sentenceSpeechText = trim((string) $q->correct_answer);
                $revealedTokens = $dictionary->tokenizeForDisplay($sentenceSpeechText);
            } else {
                $revealedTokens = [];
            }

            $answerIsLatin = ! preg_match('/\p{Arabic}/u', (string) $q->correct_answer)
                && (bool) preg_match('/[A-Za-z]/', (string) $q->correct_answer);

            $precomputedHint = $this->computeHintPayload($q, $matchPairs);
            $expectedAnswer = $this->formatCorrectAnswer((string) $q->correct_answer);
            $explanationAr = $q->term?->explanation ?: $q->term?->arabic_translation;

            foreach ($promptParts as $segment) {
                $tokens = $segment['tokens'] ?? (is_array($segment) && isset($segment[0]) ? $segment : []);
                foreach ($tokens as $tok) {
                    if (! empty($tok['is_word']) && ! empty($tok['text'])) {
                        $lowerTok = mb_strtolower((string) $tok['text'], 'UTF-8');
                        if (! isset($glossaryMap[$lowerTok])) {
                            $entry = $dictionary->lookup((string) $tok['text']);
                            if ($entry['word'] !== '') {
                                $glossaryMap[$lowerTok] = $entry;
                            }
                        }
                    }
                }
            }

            foreach ($revealedTokens as $tok) {
                if (! empty($tok['is_word']) && ! empty($tok['text'])) {
                    $lowerTok = mb_strtolower((string) $tok['text'], 'UTF-8');
                    if (! isset($glossaryMap[$lowerTok])) {
                        $entry = $dictionary->lookup((string) $tok['text']);
                        if ($entry['word'] !== '') {
                            $glossaryMap[$lowerTok] = $entry;
                        }
                    }
                }
            }

            return [
                'id' => $q->id,
                'term_id' => $q->term_id,
                'type' => $q->type->value,
                'prompt' => $q->prompt,
                'prompt_is_english' => $isEnglishPrompt,
                'prompt_parts' => $promptParts,
                'sentence_speech_text' => $sentenceSpeechText,
                'revealed_tokens' => $revealedTokens,
                'answer_is_latin' => $answerIsLatin,
                'options' => $q->options ?? [],
                'expected_answer' => $expectedAnswer,
                'explanation_ar' => $explanationAr,
                'hint' => $q->hint,
                'precomputed_hint' => $precomputedHint['text'],
                'hint_eliminated_options' => $precomputedHint['eliminated_options'],
                'hint_match_pair' => $precomputedHint['match_pair'],
                'audio_url' => $q->audio_url ?: $q->term?->audio_url,
                'image_url' => $q->image_url,
                'english_term' => $q->term?->english_term,
                'match_pairs' => $matchPairs,
                'match_left' => $matchLeft,
                'match_right' => $matchRight,
            ];
        })->values()->all();

        $this->wordGlossaryMap = $glossaryMap;
    }

    private function resetQuestionInput(): void
    {
        $this->selectedAnswer = '';
        $this->translationMode = 'word_bank';
        $this->speakingSimilarity = null;
        $this->selectedWordIndices = [];
        $this->selectedLeftKey = null;
        $this->selectedRightKey = null;
        $this->matchedPairs = [];
        $this->matchWrongPair = [];
        $this->matchMistakes = 0;
        $this->hintUsedForCurrent = false;
        $this->activeHintBox = null;
        $this->hintErrorMessage = null;
        $this->eliminatedOptions = [];
        $this->hintedMatchPair = [];
        $this->inspectedWord = null;
        $this->checked = false;
        $this->isCorrect = false;
        $this->feedbackCorrectAnswer = '';
        $this->feedbackArabicExplanation = null;
        $this->feedbackHint = null;
    }

    /**
     * Precompute smart hint text, 50/50 eliminated options, and match pair once during question mapping
     * so clicking "Hint" executes with zero database queries.
     *
     * @param  array<string, string>  $matchPairs
     * @return array{text: string, eliminated_options: array<int, string>, match_pair: array{left?: string, right?: string}}
     */
    private function computeHintPayload(Question $question, array $matchPairs): array
    {
        $options = is_array($question->options) ? $question->options : [];
        $optionLabels = array_values(array_map(
            fn ($opt): string => is_array($opt) ? (string) ($opt['label'] ?? '') : (string) $opt,
            $options,
        ));

        if ($question->type === QuestionType::MultipleChoice) {
            $wrongOptions = array_values(array_filter(
                $optionLabels,
                fn (string $opt): bool => $opt !== '' && Question::normalizeText($opt) !== Question::normalizeText((string) $question->correct_answer),
            ));
            $contextNote = $question->hint ? " ({$question->hint})" : '';

            return [
                'text' => 'تم استبعاد خيارين خاطئين لمساعدتك (50/50).'.$contextNote,
                'eliminated_options' => array_slice($wrongOptions, 0, 2),
                'match_pair' => [],
            ];
        }

        if ($question->type === QuestionType::FillBlank) {
            $wrongOptions = array_values(array_filter(
                $optionLabels,
                fn (string $opt): bool => $opt !== '' && Question::normalizeText($opt) !== Question::normalizeText((string) $question->correct_answer),
            ));

            $decoded = json_decode((string) $question->correct_answer, true);
            $target = is_array($decoded) ? (string) ($decoded[0] ?? '') : (string) $question->correct_answer;
            $firstLetter = mb_strtoupper(mb_substr(trim($target), 0, 1, 'UTF-8'), 'UTF-8');
            $length = mb_strlen(trim($target), 'UTF-8');
            $contextNote = $question->hint ? " — {$question->hint}" : '';

            return [
                'text' => "يبدأ المصطلح المطلوب بـ {$firstLetter}... ({$length} حرفاً){$contextNote}",
                'eliminated_options' => array_slice($wrongOptions, 0, 2),
                'match_pair' => [],
            ];
        }

        if ($question->type === QuestionType::Translation) {
            $words = preg_split('/\s+/u', trim((string) $question->correct_answer)) ?: [];
            $revealed = implode(' ', array_slice($words, 0, min(2, count($words))));

            return [
                'text' => "أول كلمتين من الترجمة الصحيحة: «{$revealed}»",
                'eliminated_options' => [],
                'match_pair' => [],
            ];
        }

        if ($question->type === QuestionType::Dictation) {
            $words = preg_split('/\s+/u', trim((string) $question->correct_answer)) ?: [];
            $firstWord = $words[0] ?? '';

            return [
                'text' => "تبدأ الجملة المسموعة بكلمة ({$firstWord}...) وتضم ".count($words).' كلمات.',
                'eliminated_options' => [],
                'match_pair' => [],
            ];
        }

        if ($question->type === QuestionType::Speaking) {
            return [
                'text' => $question->hint ?: 'استمع للنطق الصحيح أولاً ثم انطق العبارة بوضوح وبسرعة متوسطة.',
                'eliminated_options' => [],
                'match_pair' => [],
            ];
        }

        if ($question->type === QuestionType::WordMatching) {
            $firstEn = array_key_first($matchPairs);
            $firstPair = $firstEn !== null ? ['left' => (string) $firstEn, 'right' => (string) $matchPairs[$firstEn]] : [];

            return [
                'text' => $firstEn !== null
                    ? "تلميح المطابقة: تم تمييز زوج متطابق باللون الكهرماني ({$firstEn})."
                    : 'تم إكمال جميع الأزواج المتطابقة.',
                'eliminated_options' => [],
                'match_pair' => $firstPair,
            ];
        }

        $target = trim((string) $question->correct_answer);
        $firstLetter = mb_substr($target, 0, 1, 'UTF-8');
        $length = mb_strlen($target, 'UTF-8');

        return [
            'text' => "يبدأ النص المطلوب بـ {$firstLetter}... ({$length} حرفاً).",
            'eliminated_options' => [],
            'match_pair' => [],
        ];
    }

    /**
     * Apply the precomputed hint state cleanly without hitting the database.
     *
     * @param  array<string, mixed>  $questionData
     */
    private function applyPrecomputedHint(array $questionData): string
    {
        $eliminated = is_array($questionData['hint_eliminated_options'] ?? null)
            ? $questionData['hint_eliminated_options']
            : [];

        if ($eliminated !== []) {
            $this->eliminatedOptions = $eliminated;
            if (in_array($this->selectedAnswer, $this->eliminatedOptions, true)) {
                $this->selectedAnswer = '';
            }
        }

        if (($questionData['type'] ?? '') === QuestionType::WordMatching->value) {
            $pairs = $questionData['match_pairs'] ?? [];
            foreach ($pairs as $en => $ar) {
                if (! isset($this->matchedPairs[$en])) {
                    $this->hintedMatchPair = ['left' => $en, 'right' => $ar];

                    return "تلميح المطابقة: تم تمييز زوج متطابق باللون الكهرماني ({$en}).";
                }
            }

            return 'تم إكمال جميع الأزواج المتطابقة.';
        }

        return (string) ($questionData['precomputed_hint'] ?? '');
    }

    private function evaluateMatchPair(
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $questionData = $this->questions[$this->currentIndex] ?? null;
        if (! $questionData || $questionData['type'] !== QuestionType::WordMatching->value) {
            return;
        }

        $left = (string) $this->selectedLeftKey;
        $right = (string) $this->selectedRightKey;
        $expectedPairs = $questionData['match_pairs'] ?? [];

        $this->selectedLeftKey = null;
        $this->selectedRightKey = null;

        $isPairMatch = isset($expectedPairs[$left])
            && Question::normalizeText((string) $expectedPairs[$left]) === Question::normalizeText($right);

        $user = Auth::user();

        if (! $isPairMatch) {
            $this->matchMistakes++;
            $this->matchWrongPair = ['left' => $left, 'right' => $right];

            if (! $this->isReviewMode) {
                if ($user) {
                    $this->hearts = $gamificationService->loseHeart($user)->hearts;
                } else {
                    $this->hearts = max(0, $this->hearts - 1);
                }

                if ($this->hearts <= 0) {
                    $this->failedOutOfHearts = true;
                    if ($user) {
                        $this->nextHeartMinutes = $gamificationService->minutesUntilNextHeart($user);
                    }
                }
            }

            $this->dispatch('stats-updated');
            $this->dispatch('feedback-tone', isCorrect: false);
            $this->dispatch('match-mismatch');

            return;
        }

        $this->matchedPairs[$left] = $right;
        $this->matchWrongPair = [];
        $this->dispatch('speak-term', text: $left);

        if (count($this->matchedPairs) < count($expectedPairs)) {
            $this->dispatch('feedback-tone', isCorrect: true);

            return;
        }

        $question = Question::query()->with('term')->findOrFail($questionData['id']);

        $this->isCorrect = $question->checkAnswer($this->matchedPairs);
        $this->checked = true;
        $this->feedbackCorrectAnswer = 'تمت مطابقة جميع الأزواج بنجاح';
        $this->feedbackArabicExplanation = $question->term?->explanation ?: $question->term?->arabic_translation;
        $this->feedbackHint = $question->hint;

        if ($this->isCorrect) {
            $this->correctCount++;
            if ($user && $this->isReviewMode) {
                $gamificationService->awardXp($user, self::REVIEW_XP_PER_CORRECT);
                $this->sessionXpEarned += self::REVIEW_XP_PER_CORRECT;
            }
        }

        if ($user && $question->term) {
            $rating = $this->matchMistakes === 0 ? 3 : 2;
            $spacedRepetitionService->recordReview($user, $question->term, $rating);
        }

        $this->recordSeenQuestion($user, $question);

        $this->dispatch('stats-updated');
        $this->dispatch('feedback-tone', isCorrect: true);
    }

    /**
     * @param  array<string, mixed>  $questionData
     */
    private function resolveSubmittedAnswer(array $questionData): string|array
    {
        if (in_array($questionData['type'], [QuestionType::Translation->value, QuestionType::Dictation->value], true)
            && ! empty($questionData['options'])
            && $this->translationMode === 'word_bank') {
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
            } elseif ($this->lessonId && ($lesson = Lesson::query()->find($this->lessonId))) {
                $result = $gamificationService->recordLessonCompletion($user, $lesson, $scorePercentage);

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

    private function recordSeenQuestion(?User $user, Question $question): void
    {
        if (! $user) {
            return;
        }

        $typeValue = $question->type instanceof QuestionType
            ? $question->type->value
            : (string) $question->type;
        $hash = $question->question_hash ?: Question::computeHash($typeValue, (string) $question->prompt);

        UserQuestionHistory::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'lesson_id' => $question->lesson_id,
                'question_hash' => $hash,
            ],
            [
                'question_id' => $question->id,
                'prompt_preview' => mb_substr((string) $question->prompt, 0, 200, 'UTF-8'),
                'seen_at' => now(),
            ],
        );
    }

    private function resolveLessonSourceText(Lesson $lesson): string
    {
        $parts = array_filter([
            $lesson->module?->source_content,
            $lesson->source_excerpt,
            $lesson->module?->source_excerpt,
            $lesson->module?->description,
            $lesson->title,
        ]);

        foreach ($lesson->questions as $question) {
            if ($question->term) {
                $parts[] = "{$question->term->english_term}: {$question->term->arabic_translation} — {$question->term->context_example}";
            }
        }

        return trim(implode("\n", array_unique($parts)));
    }
}
