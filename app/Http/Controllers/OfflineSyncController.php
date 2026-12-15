<?php

namespace App\Http\Controllers;

use App\Enums\LessonStatus;
use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notebook;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Models\UserQuestionHistory;
use App\Services\GamificationService;
use App\Services\GeminiCurriculumService;
use App\Services\SpacedRepetitionService;
use App\Services\WordDictionaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OfflineSyncController extends Controller
{
    public function bundle(Request $request, WordDictionaryService $dictionary): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notebooks = Notebook::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->get([
                'id',
                'title',
                'title_ar',
                'description',
                'notebook_ref',
                'summary',
                'order_index',
            ]);

        $modules = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->get([
                'id',
                'notebook_id',
                'title',
                'title_ar',
                'description',
                'notebook_title',
                'source_name',
                'source_type',
                'source_order',
                'source_status',
                'source_excerpt',
                'order_index',
            ]);

        $moduleIds = $modules->pluck('id');

        $lessons = Lesson::query()
            ->where('is_published', true)
            ->whereIn('module_id', $moduleIds)
            ->orderBy('order_index')
            ->get([
                'id',
                'module_id',
                'title',
                'title_ar',
                'order_index',
                'xp_reward',
                'source_excerpt',
                'focus_angle',
            ]);

        $progressByLesson = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('lesson_id');

        $terms = Term::query()
            ->whereIn('module_id', $moduleIds)
            ->orderBy('english_term')
            ->get([
                'id',
                'module_id',
                'english_term',
                'arabic_translation',
                'phonetic',
                'audio_url',
                'context_example',
                'explanation',
            ]);

        $questions = Question::query()
            ->with('term')
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->orderBy('lesson_id')
            ->orderBy('order_index')
            ->get();

        $glossaryMap = [];
        $mappedQuestions = $questions->map(function (Question $q) use ($dictionary, &$glossaryMap): array {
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
            }

            $tokens = $dictionary->tokenizeForDisplay($q->prompt);
            foreach ($tokens as $tok) {
                if (! empty($tok['is_word']) && ! empty($tok['text'])) {
                    $lower = mb_strtolower((string) $tok['text'], 'UTF-8');
                    if (! isset($glossaryMap[$lower])) {
                        $entry = $dictionary->lookup((string) $tok['text']);
                        if ($entry['word'] !== '') {
                            $glossaryMap[$lower] = $entry;
                        }
                    }
                }
            }

            $decodedExpected = json_decode((string) $q->correct_answer, true);
            $expectedAnswer = is_array($decodedExpected) ? implode(' ', $decodedExpected) : (string) $q->correct_answer;

            return [
                'id' => $q->id,
                'lesson_id' => $q->lesson_id,
                'term_id' => $q->term_id,
                'type' => $q->type->value,
                'prompt' => $q->prompt,
                'options' => $q->options ?? [],
                'expected_answer' => $expectedAnswer,
                'explanation_ar' => $q->term?->explanation ?: $q->term?->arabic_translation,
                'hint' => $q->hint,
                'audio_url' => $q->audio_url ?: $q->term?->audio_url,
                'image_url' => $q->image_url,
                'english_term' => $q->term?->english_term,
                'match_pairs' => $matchPairs,
                'match_left' => $matchLeft,
                'match_right' => $matchRight,
                'question_hash' => $q->question_hash,
            ];
        })->values();

        $lessonPayload = $lessons->map(function (Lesson $lesson) use ($progressByLesson): array {
            /** @var UserLessonProgress|null $progress */
            $progress = $progressByLesson->get($lesson->id);

            return [
                'id' => $lesson->id,
                'module_id' => $lesson->module_id,
                'title' => $lesson->title,
                'title_ar' => $lesson->title_ar,
                'order_index' => $lesson->order_index,
                'xp_reward' => $lesson->xp_reward,
                'status' => ($progress?->status ?? LessonStatus::Locked)->value,
                'score_percentage' => $progress?->score_percentage ?? 0,
            ];
        })->values();

        return response()->json([
            'version' => md5((string) $questions->count().'-'.(string) $terms->count().'-'.(string) $modules->count()),
            'generated_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'total_xp' => $user->total_xp,
                'level' => $user->level,
                'current_streak' => $user->current_streak,
                'hearts' => $user->hearts,
                'daily_goal_xp' => $user->daily_goal_xp,
            ],
            'notebooks' => $notebooks,
            'modules' => $modules,
            'lessons' => $lessonPayload,
            'terms' => $terms,
            'questions' => $mappedQuestions,
            'word_glossary_map' => $glossaryMap,
        ]);
    }

    public function sync(
        Request $request,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
        GeminiCurriculumService $geminiService,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'answers.*.submitted_answer' => ['nullable'],
            'answers.*.match_mistakes' => ['nullable', 'integer', 'min:0'],
            'lesson_completions' => ['nullable', 'array'],
            'lesson_completions.*.lesson_id' => ['required', 'integer', 'exists:lessons,id'],
            'lesson_completions.*.score_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'refresh_questions' => ['nullable', 'boolean'],
            'target_lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
        ]);

        $syncedAnswersCount = 0;
        $syncedLessonsCount = 0;
        $lastTouchedLessonId = $validated['target_lesson_id'] ?? null;

        foreach ($validated['answers'] ?? [] as $row) {
            $question = Question::query()->with('term')->find($row['question_id']);
            if (! $question) {
                continue;
            }

            $lastTouchedLessonId = $lastTouchedLessonId ?: $question->lesson_id;
            $submitted = $row['submitted_answer'] ?? '';
            $isCorrect = $question->checkAnswer($submitted);
            $matchMistakes = (int) ($row['match_mistakes'] ?? 0);

            if ($question->term) {
                $rating = $question->type === QuestionType::WordMatching
                    ? ($matchMistakes === 0 ? 3 : 2)
                    : ($isCorrect ? 3 : 1);
                $spacedRepetitionService->recordReview($user, $question->term, $rating);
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

            $syncedAnswersCount++;
        }

        foreach ($validated['lesson_completions'] ?? [] as $completionRow) {
            $lesson = Lesson::query()->find($completionRow['lesson_id']);
            if (! $lesson) {
                continue;
            }

            $lastTouchedLessonId = $lastTouchedLessonId ?: $lesson->id;
            $gamificationService->recordLessonCompletion(
                $user,
                $lesson,
                (int) $completionRow['score_percentage'],
            );
            $syncedLessonsCount++;
        }

        $addedQuestions = [];
        $shouldRefresh = (bool) ($validated['refresh_questions'] ?? true);

        if ($shouldRefresh) {
            $targetLesson = $lastTouchedLessonId
                ? Lesson::query()->with(['module', 'questions.term'])->find($lastTouchedLessonId)
                : Lesson::query()->where('is_published', true)->with(['module', 'questions.term'])->orderBy('id')->first();

            if ($targetLesson) {
                $addedQuestions = $this->appendFreshQuestionsForLesson($user, $targetLesson, $geminiService, 2);
            }
        }

        $freshUser = $user->fresh() ?? $user;
        $addedCount = count($addedQuestions);

        return response()->json([
            'synced_answers_count' => $syncedAnswersCount,
            'synced_lessons_count' => $syncedLessonsCount,
            'added_questions_count' => $addedCount,
            'new_questions' => $addedQuestions,
            'user' => [
                'total_xp' => $freshUser->total_xp,
                'level' => $freshUser->level,
                'current_streak' => $freshUser->current_streak,
                'hearts' => $freshUser->hearts,
            ],
            'message' => sprintf(
                'تمت مزامنة %d إجابة و%d دروس وإضافة %d سؤال متجدد.',
                $syncedAnswersCount,
                $syncedLessonsCount,
                $addedCount,
            ),
        ]);
    }

    public function refreshQuestions(Request $request, GeminiCurriculumService $geminiService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'count' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $count = (int) ($validated['count'] ?? 3);

        $lesson = null;
        if (! empty($validated['lesson_id'])) {
            $lesson = Lesson::query()->with(['module', 'questions.term'])->find($validated['lesson_id']);
        } elseif (! empty($validated['module_id'])) {
            $lesson = Lesson::query()
                ->where('module_id', $validated['module_id'])
                ->where('is_published', true)
                ->with(['module', 'questions.term'])
                ->orderBy('order_index')
                ->first();
        } else {
            $lesson = Lesson::query()
                ->where('is_published', true)
                ->with(['module', 'questions.term'])
                ->orderBy('id')
                ->first();
        }

        if (! $lesson) {
            return response()->json([
                'added_questions_count' => 0,
                'questions' => [],
                'message' => 'لا توجد دروس متاحة للتحديث حالياً.',
            ]);
        }

        $added = $this->appendFreshQuestionsForLesson($user, $lesson, $geminiService, $count);

        return response()->json([
            'added_questions_count' => count($added),
            'questions' => $added,
            'message' => sprintf('تم تحديث الدفتر وإضافة %d أسئلة جديدة بدون حذف الأسئلة السابقة.', count($added)),
        ]);
    }

    /**
     * Append fresh non-duplicate questions to an existing lesson without deleting any existing terms or questions.
     *
     * @return array<int, array<string, mixed>>
     */
    private function appendFreshQuestionsForLesson(
        User $user,
        Lesson $lesson,
        GeminiCurriculumService $geminiService,
        int $count,
    ): array {
        $existingQuestions = $lesson->questions()->with('term')->get();
        $excludePrompts = [];
        $seenHashes = [];

        foreach ($existingQuestions as $q) {
            $excludePrompts[] = (string) $q->prompt;
            $typeValue = $q->type instanceof QuestionType ? $q->type->value : (string) $q->type;
            $seenHashes[] = $q->question_hash ?: Question::computeHash($typeValue, (string) $q->prompt);
        }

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

        $sourceParts = array_filter([
            $lesson->module?->source_content,
            $lesson->source_excerpt,
            $lesson->module?->source_excerpt,
            $lesson->module?->description,
            $lesson->title,
        ]);

        foreach ($existingQuestions as $q) {
            if ($q->term) {
                $sourceParts[] = "{$q->term->english_term}: {$q->term->arabic_translation}";
            }
        }

        $sourceText = trim(implode("\n", array_unique($sourceParts)));
        if ($sourceText === '') {
            return [];
        }

        $generated = $geminiService->generateFreshQuestions(
            sourceText: $sourceText,
            excludeQuestions: array_values(array_unique($excludePrompts)),
            seenHashes: array_values(array_unique($seenHashes)),
            difficulty: 'intermediate',
            focusAngle: $lesson->focus_angle ?: 'exam_scenarios',
            count: $count,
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
        $added = [];

        foreach ($generated['questions'] as $offset => $qRow) {
            $type = QuestionType::tryFrom((string) $qRow['type']) ?? QuestionType::MultipleChoice;
            $prompt = (string) $qRow['prompt'];
            $hash = (string) ($qRow['question_hash'] ?? Question::computeHash($type->value, $prompt));

            if (in_array($hash, $seenHashes, true)) {
                continue;
            }
            $seenHashes[] = $hash;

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

            $added[] = [
                'id' => $created->id,
                'lesson_id' => $created->lesson_id,
                'type' => $created->type->value,
                'prompt' => $created->prompt,
            ];
        }

        return $added;
    }
}
