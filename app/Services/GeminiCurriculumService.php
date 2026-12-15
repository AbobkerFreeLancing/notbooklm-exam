<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GeminiCurriculumService
{
    /** @var array<string, string> */
    public const array FOCUS_ANGLES = [
        'core_concepts' => 'المفاهيم الأساسية والتعريفات',
        'term_comparison' => 'المقارنة بين المصطلحات والاختلافات',
        'exam_scenarios' => 'سيناريوهات وتطبيقات الامتحان',
    ];

    /** @var array<string, string> */
    public const array DIFFICULTIES = [
        'beginner' => 'تمهيدي',
        'intermediate' => 'متوسط (مستوى الامتحان)',
        'advanced' => 'متقدم',
    ];

    public function __construct(
        private readonly LectureImportService $lectureImportService,
    ) {}

    /**
     * Generate fresh, non-repeating exam questions from a NotebookLM source or lecture excerpt
     * using Gemini API when configured, or an intelligent multi-angle local fallback.
     *
     * @param  array<int, string>  $excludeQuestions
     * @param  array<int, string>  $seenHashes
     * @return array{
     *     used_gemini: bool,
     *     model: string,
     *     terms: array<int, array<string, mixed>>,
     *     questions: array<int, array<string, mixed>>
     * }
     */
    public function generateFreshQuestions(
        string $sourceText,
        array $excludeQuestions = [],
        array $seenHashes = [],
        string $difficulty = 'intermediate',
        string $focusAngle = 'exam_scenarios',
        int $count = 5,
    ): array {
        $cleanSource = trim($sourceText);
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $apiKey = trim((string) config('services.gemini.api_key', ''));

        $seenHashMap = $this->buildSeenHashMap($seenHashes);
        $seenPromptMap = $this->buildSeenPromptMap($excludeQuestions);

        $geminiTerms = [];
        $geminiQuestions = [];
        $usedGemini = false;

        if ($apiKey !== '' && $cleanSource !== '') {
            $remote = $this->requestGeminiPayload(
                apiKey: $apiKey,
                model: $model,
                sourceText: $cleanSource,
                excludeQuestions: $excludeQuestions,
                difficulty: $difficulty,
                focusAngle: $focusAngle,
                count: $count,
            );

            if ($remote !== null) {
                $usedGemini = true;
                $geminiTerms = $this->normalizeTerms($remote['terms'] ?? []);
                $geminiQuestions = $this->filterUniqueQuestions(
                    $this->normalizeQuestions($remote['questions'] ?? []),
                    $seenHashMap,
                    $seenPromptMap,
                );
            }
        }

        if (count($geminiQuestions) >= $count) {
            return [
                'used_gemini' => $usedGemini,
                'model' => $usedGemini ? $model : 'local-fallback',
                'terms' => $geminiTerms,
                'questions' => array_slice($geminiQuestions, 0, $count),
            ];
        }

        $fallback = $this->buildLocalFreshRound(
            sourceText: $cleanSource,
            seenHashMap: $seenHashMap,
            seenPromptMap: $seenPromptMap,
            difficulty: $difficulty,
            focusAngle: $focusAngle,
            neededCount: max(1, $count - count($geminiQuestions)),
        );

        $mergedTerms = $this->mergeTerms($geminiTerms, $fallback['terms']);
        $mergedQuestions = array_slice([...$geminiQuestions, ...$fallback['questions']], 0, $count);

        return [
            'used_gemini' => $usedGemini,
            'model' => $usedGemini ? $model : 'local-fallback',
            'terms' => $mergedTerms,
            'questions' => $mergedQuestions,
        ];
    }

    /**
     * Build and persist an entire Module (plus multi-angle Lessons, Terms, and Questions)
     * linked to a NotebookLM study source.
     *
     * @return array{
     *     module: Module,
     *     lessons: array<int, Lesson>,
     *     terms_saved: int,
     *     questions_saved: int,
     *     used_gemini: bool
     * }
     */
    public function createModuleFromNotebook(
        string $notebookTitle,
        string $sourceText,
        ?string $notebookRef = null,
        string $focusAngle = 'exam_scenarios',
        string $difficulty = 'intermediate',
        int $lessonCount = 2,
        ?string $moduleTitleEn = null,
        ?string $moduleTitleAr = null,
    ): array {
        $lessonCount = max(1, min(4, $lessonCount));
        $cleanNotebookTitle = trim($notebookTitle) !== '' ? trim($notebookTitle) : 'NotebookLM Exam Source';
        $cleanSource = trim($sourceText);
        $excerpt = Str::limit(preg_replace('/\s+/u', ' ', $cleanSource) ?? $cleanSource, 280);

        $angles = array_values(array_unique([
            $focusAngle,
            'core_concepts',
            'term_comparison',
            'exam_scenarios',
        ]));

        return DB::transaction(function () use (
            $cleanNotebookTitle,
            $cleanSource,
            $notebookRef,
            $excerpt,
            $difficulty,
            $lessonCount,
            $moduleTitleEn,
            $moduleTitleAr,
            $angles,
        ): array {
            $nextModuleOrder = ((int) Module::query()->max('order_index')) + 1;

            $module = Module::query()->create([
                'title' => trim((string) $moduleTitleEn) ?: $cleanNotebookTitle,
                'title_ar' => trim((string) $moduleTitleAr) ?: "مسار: {$cleanNotebookTitle}",
                'description' => "NotebookLM Exam Path ({$difficulty})",
                'notebook_title' => $cleanNotebookTitle,
                'notebook_ref' => $notebookRef ? trim($notebookRef) : null,
                'source_content' => $cleanSource,
                'source_excerpt' => $excerpt,
                'order_index' => $nextModuleOrder,
                'is_published' => true,
            ]);

            $chunks = $this->lectureImportService->splitIntoChunks($cleanSource);
            $excludePrompts = [];
            $seenHashes = [];
            $termsSaved = 0;
            $questionsSaved = 0;
            $usedGemini = false;
            $createdLessons = [];

            for ($i = 0; $i < $lessonCount; $i++) {
                $angle = $angles[$i % count($angles)];
                $angleLabel = self::FOCUS_ANGLES[$angle] ?? $angle;
                $chunkSlice = $chunks[$i] ?? $chunks[0] ?? ['content' => $cleanSource, 'title' => $cleanNotebookTitle];

                $generated = $this->generateFreshQuestions(
                    sourceText: count($chunks) > 1 ? ($chunkSlice['content']."\n\n".$cleanSource) : $cleanSource,
                    excludeQuestions: $excludePrompts,
                    seenHashes: $seenHashes,
                    difficulty: $difficulty,
                    focusAngle: $angle,
                    count: 5,
                );

                if ($generated['used_gemini']) {
                    $usedGemini = true;
                }

                $termsByLower = [];
                foreach ($generated['terms'] as $termRow) {
                    $en = trim((string) ($termRow['english_term'] ?? ''));
                    $ar = trim((string) ($termRow['arabic_translation'] ?? ''));
                    if ($en === '' || $ar === '') {
                        continue;
                    }

                    $term = Term::query()->firstOrCreate(
                        [
                            'module_id' => $module->id,
                            'english_term' => $en,
                        ],
                        [
                            'arabic_translation' => $ar,
                            'explanation' => $termRow['explanation'] ?? null,
                            'phonetic' => $termRow['phonetic'] ?? null,
                            'context_example' => $termRow['context_example'] ?? null,
                        ],
                    );

                    if ($term->wasRecentlyCreated) {
                        $termsSaved++;
                    }
                    $termsByLower[mb_strtolower($en, 'UTF-8')] = $term;
                }

                $lesson = Lesson::query()->create([
                    'module_id' => $module->id,
                    'title' => ($chunkSlice['title'] ?? $cleanNotebookTitle).' — '.Str::headline($angle),
                    'title_ar' => sprintf('المرحلة %d: %s', $i + 1, $angleLabel),
                    'order_index' => $i + 1,
                    'xp_reward' => 25 + ($i * 5),
                    'source_excerpt' => Str::limit($chunkSlice['content'] ?? $excerpt, 320),
                    'focus_angle' => $angle,
                    'is_published' => true,
                ]);

                foreach ($generated['questions'] as $qIdx => $qRow) {
                    $type = QuestionType::tryFrom((string) $qRow['type']) ?? QuestionType::MultipleChoice;
                    $prompt = (string) $qRow['prompt'];
                    $hash = (string) ($qRow['question_hash'] ?? Question::computeHash($type->value, $prompt));

                    $excludePrompts[] = $prompt;
                    $seenHashes[] = $hash;

                    $englishKey = mb_strtolower(trim((string) ($qRow['english_term'] ?? '')), 'UTF-8');
                    $termId = $termsByLower[$englishKey]->id
                        ?? Term::query()->where('module_id', $module->id)->value('id');

                    Question::query()->create([
                        'lesson_id' => $lesson->id,
                        'term_id' => $termId,
                        'type' => $type,
                        'prompt' => $prompt,
                        'options' => is_array($qRow['options'] ?? null) && $qRow['options'] !== [] ? array_values($qRow['options']) : null,
                        'correct_answer' => (string) $qRow['correct_answer'],
                        'hint' => $qRow['hint'] ?? null,
                        'order_index' => $qIdx + 1,
                        'question_hash' => $hash,
                    ]);

                    $questionsSaved++;
                }

                $createdLessons[] = $lesson;
            }

            return [
                'module' => $module,
                'lessons' => $createdLessons,
                'terms_saved' => $termsSaved,
                'questions_saved' => $questionsSaved,
                'used_gemini' => $usedGemini,
            ];
        });
    }

    /**
     * Call Google Gemini generateContent endpoint expecting structured JSON output.
     *
     * @param  array<int, string>  $excludeQuestions
     * @return array<string, mixed>|null
     */
    private function requestGeminiPayload(
        string $apiKey,
        string $model,
        string $sourceText,
        array $excludeQuestions,
        string $difficulty,
        string $focusAngle,
        int $count,
    ): ?array {
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $endpoint = "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";

        $excludeBlock = $excludeQuestions === []
            ? 'None'
            : implode("\n- ", array_slice($excludeQuestions, 0, 25));

        $angleDescription = self::FOCUS_ANGLES[$focusAngle] ?? $focusAngle;

        $prompt = <<<PROMPT
You are an academic exam-prep curriculum generator for "notbooklm-exam" (bilingual English exam prep for Arabic students).
Based STRICTLY on the NotebookLM study source below, generate {$count} fresh, non-repeating exam questions and extract key technical English terms.

Study Source:
\"\"\"
{$sourceText}
\"\"\"

Requirements:
- Difficulty: {$difficulty}
- Focus Angle: {$focusAngle} ({$angleDescription})
- DO NOT repeat or paraphrase any of these previously seen questions:
- {$excludeBlock}
- Mix question types across: "multiple_choice", "translation", "fill_in_the_blank", "word_matching".
- Exam terms and fill-in-the-blank prompts MUST keep technical exam phrasing in clear English, with Arabic translations and concise exam explanations ("hint").
- For "word_matching", return "options" as an array of objects [{"en":"...","ar":"..."}] (3 to 4 pairs) and "correct_answer" as a JSON object string mapping English to Arabic.

Return ONLY valid JSON matching this schema:
{
  "terms": [
    {
      "english_term": "string",
      "arabic_translation": "string",
      "phonetic": "string or null",
      "context_example": "string",
      "explanation": "Arabic explanation string"
    }
  ],
  "questions": [
    {
      "english_term": "string",
      "type": "multiple_choice | translation | fill_in_the_blank | word_matching",
      "prompt": "string",
      "options": ["array of strings or pair objects"],
      "correct_answer": "string",
      "hint": "Arabic exam note explaining why this answer matters"
    }
  ]
}
PROMPT;

        try {
            $response = Http::timeout(25)
                ->acceptJson()
                ->post($endpoint, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.85,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            if (trim($rawText) === '') {
                return null;
            }

            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($rawText)) ?? trim($rawText);
            $decoded = json_decode($cleaned, true);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable $e) {
            Log::warning('GeminiCurriculumService request failed, falling back locally.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Deterministic yet multi-angle local question generator used when Gemini API key is absent or unavailable.
     * Ensures zero duplicate prompts against seenHashes and excludeQuestions across repeated rounds.
     *
     * @param  array<string, bool>  $seenHashMap
     * @param  array<string, bool>  $seenPromptMap
     * @return array{terms: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>}
     */
    private function buildLocalFreshRound(
        string $sourceText,
        array &$seenHashMap,
        array &$seenPromptMap,
        string $difficulty,
        string $focusAngle,
        int $neededCount,
    ): array {
        $chunks = $this->lectureImportService->splitIntoChunks($sourceText);
        $terms = $this->lectureImportService->extractTermsFromChunks($chunks);

        if ($terms === []) {
            $terms = $this->extractFallbackConcepts($sourceText);
        }

        if ($terms === []) {
            $terms = [
                [
                    'english_term' => 'Schema definition',
                    'arabic_translation' => 'تعريف المخطط',
                    'phonetic' => 'ˈskiːmə ˌdefɪˈnɪʃən',
                    'context_example' => 'Schema definition specifies tables, columns, and integrity constraints.',
                    'explanation' => 'تحديد البنية المنطقية للجداول والقيود في قاعدة البيانات.',
                ],
                [
                    'english_term' => 'Concurrency control',
                    'arabic_translation' => 'التحكم في التزامن',
                    'phonetic' => 'kənˈkʌrənsi kənˈtroʊl',
                    'context_example' => 'Concurrency control coordinates simultaneous transactions to preserve consistency.',
                    'explanation' => 'تنسيق تنفيذ المعاملات المتزامنة لمنع التعارض.',
                ],
                [
                    'english_term' => 'Data independence',
                    'arabic_translation' => 'استقلالية البيانات',
                    'phonetic' => 'ˈdeɪtə ˌɪndɪˈpendəns',
                    'context_example' => 'Data independence shields application programs from physical storage changes.',
                    'explanation' => 'حماية البرامج من التغييرات على مستوى التخزين الفيزيائي.',
                ],
            ];
        }

        $arabicPool = collect($terms)->pluck('arabic_translation')
            ->merge(['التحكم في التزامن', 'تعريف المخطط', 'استقلالية البيانات', 'المفتاح الأساسي', 'المفتاح الأجنبي', 'النموذج العلائقي'])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $englishPool = collect($terms)->pluck('english_term')
            ->merge(['Concurrency control', 'Schema definition', 'Data independence', 'Primary key', 'Foreign key', 'Relational model'])
            ->filter()
            ->unique()
            ->values()
            ->all();

        $candidates = [];

        // Variant templates rotated across focus angles so multiple rounds never collide
        $angleOrder = match ($focusAngle) {
            'core_concepts' => ['mc_term_to_ar', 'fill_context', 'trans_en_to_ar', 'mc_ar_to_term', 'mc_exam_trap'],
            'term_comparison' => ['mc_compare', 'fill_contrast', 'trans_ar_to_en', 'mc_ar_to_term', 'word_matching'],
            default => ['mc_exam_scenario', 'fill_exam', 'trans_en_to_ar', 'mc_ar_to_term', 'mc_definition', 'word_matching'],
        };

        $difficultyBadge = $difficulty === 'advanced' ? '[Advanced Exam]' : ($difficulty === 'beginner' ? '[Core Check]' : '[Exam Practice]');

        foreach ($terms as $tIndex => $term) {
            $en = (string) $term['english_term'];
            $ar = (string) $term['arabic_translation'];
            $expl = (string) ($term['explanation'] ?? "يشير {$en} إلى {$ar}.");
            $example = trim((string) ($term['context_example'] ?? ''));

            foreach ($angleOrder as $slot => $templateKey) {
                $nextTerm = $terms[($tIndex + 1) % count($terms)];
                $built = $this->buildTemplateQuestion(
                    templateKey: $templateKey,
                    en: $en,
                    ar: $ar,
                    expl: $expl,
                    example: $example,
                    otherEn: (string) $nextTerm['english_term'],
                    arabicPool: $arabicPool,
                    englishPool: $englishPool,
                    terms: $terms,
                    difficultyBadge: $difficultyBadge,
                    variationSeed: $slot + $tIndex + 1,
                );

                if ($built !== null) {
                    $candidates[] = $built;
                }
            }
        }

        // Additional round-numbered permutations if caller requests more rounds on a tiny source
        foreach ([1, 2, 3] as $wave) {
            foreach ($terms as $term) {
                $en = (string) $term['english_term'];
                $ar = (string) $term['arabic_translation'];
                $expl = (string) ($term['explanation'] ?? "المصطلح {$en} يعني {$ar}.");
                $distractors = collect($arabicPool)->reject(fn ($v) => $v === $ar)->take(3)->values()->all();
                $options = collect([$ar, ...$distractors])->shuffle()->values()->all();

                $candidates[] = [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "مراجعة رقمية ({$wave}) — {$difficultyBadge}: عند قراءة «{$en}» في ورقة الامتحان، ما المعنى الأدق؟",
                    'options' => $options,
                    'correct_answer' => $ar,
                    'hint' => $expl,
                ];
            }
        }

        $filtered = $this->filterUniqueQuestions($candidates, $seenHashMap, $seenPromptMap);

        return [
            'terms' => $terms,
            'questions' => array_slice($filtered, 0, $neededCount),
        ];
    }

    /**
     * @param  array<int, string>  $arabicPool
     * @param  array<int, string>  $englishPool
     * @param  array<int, array<string, mixed>>  $terms
     * @return array<string, mixed>|null
     */
    private function buildTemplateQuestion(
        string $templateKey,
        string $en,
        string $ar,
        string $expl,
        string $example,
        string $otherEn,
        array $arabicPool,
        array $englishPool,
        array $terms,
        string $difficultyBadge,
        int $variationSeed,
    ): ?array {
        $arDistractors = collect($arabicPool)->reject(fn ($v) => $v === $ar)->take(3)->values()->all();
        $enDistractors = collect($englishPool)->reject(fn ($v) => $v === $en)->take(3)->values()->all();

        switch ($templateKey) {
            case 'mc_term_to_ar':
                return [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "{$difficultyBadge} ما المقصود علمياً بالمصطلح الإنجليزي \"{$en}\"؟",
                    'options' => collect([$ar, ...$arDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $ar,
                    'hint' => $expl,
                ];

            case 'mc_ar_to_term':
                return [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "اختر المصطلح الإنجليزي الموازي في الامتحان لمفهوم: «{$ar}»",
                    'options' => collect([$en, ...$enDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $en,
                    'hint' => "المصطلح بالإنجليزية هو {$en}: {$expl}",
                ];

            case 'mc_exam_scenario':
                return [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "{$difficultyBadge} وصف الامتحان يقول: «{$expl}» — ما المصطلح الإنجليزي المطابق؟",
                    'options' => collect([$en, ...$enDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $en,
                    'hint' => "{$en} ({$ar}) — {$expl}",
                ];

            case 'mc_compare':
                if (mb_strtolower($en) === mb_strtolower($otherEn)) {
                    return null;
                }

                return [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "مقارنة امتحانية: أي المصطلحين ({$en} أم {$otherEn}) ينطبق على: «{$ar}»؟",
                    'options' => collect([$en, ...$enDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $en,
                    'hint' => "التركيز على {$en} لأن معناه: {$expl}",
                ];

            case 'mc_exam_trap':
            case 'mc_definition':
                return [
                    'english_term' => $en,
                    'type' => QuestionType::MultipleChoice->value,
                    'prompt' => "نقطة مراجعة سريعة (#{$variationSeed}): حدّد الترجمة الأدق لمصطلح {$en}:",
                    'options' => collect([$ar, ...$arDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $ar,
                    'hint' => $expl,
                ];

            case 'fill_context':
            case 'fill_contrast':
            case 'fill_exam':
                $sentence = $example !== '' && stripos($example, $en) !== false
                    ? preg_replace('/'.preg_quote($en, '/').'/i', '___', $example, 1)
                    : "In exam terminology, ___ refers to ({$ar}).";

                return [
                    'english_term' => $en,
                    'type' => QuestionType::FillBlank->value,
                    'prompt' => trim((string) $sentence),
                    'options' => collect([$en, ...$enDistractors])->shuffle()->values()->all(),
                    'correct_answer' => $en,
                    'hint' => "{$ar}: {$expl}",
                ];

            case 'trans_en_to_ar':
                $words = preg_split('/\s+/u', trim($ar)) ?: [$ar];
                $extraWords = ['النظام', 'البيانات', 'الشبكة', 'العميل'];
                $bank = collect([...$words, ...array_slice($extraWords, 0, 2)])->unique()->shuffle()->values()->all();

                return [
                    'english_term' => $en,
                    'type' => QuestionType::Translation->value,
                    'prompt' => $en,
                    'options' => $bank,
                    'correct_answer' => $ar,
                    'hint' => $expl,
                ];

            case 'trans_ar_to_en':
                $words = preg_split('/\s+/u', trim($en)) ?: [$en];
                $bank = collect([...$words, 'system', 'layer'])->unique()->shuffle()->values()->all();

                return [
                    'english_term' => $en,
                    'type' => QuestionType::Translation->value,
                    'prompt' => "اكتب أو ركّب المصطلح الإنجليزي المقابل لـ: {$ar}",
                    'options' => $bank,
                    'correct_answer' => $en,
                    'hint' => $expl,
                ];

            case 'word_matching':
                $pairs = [];
                foreach (array_slice($terms, 0, 4) as $t) {
                    $pairs[(string) $t['english_term']] = (string) $t['arabic_translation'];
                }
                if (count($pairs) < 2) {
                    return null;
                }
                $pairOptions = [];
                foreach ($pairs as $pairEn => $pairAr) {
                    $pairOptions[] = ['en' => $pairEn, 'ar' => $pairAr];
                }

                return [
                    'english_term' => $en,
                    'type' => QuestionType::WordMatching->value,
                    'prompt' => "طابق مصطلحات مصدر NotebookLM التالية مع معانيها (#{$variationSeed}):",
                    'options' => $pairOptions,
                    'correct_answer' => json_encode($pairs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'hint' => 'اربط كل مصطلح إنجليزي بالمعنى العربي المقابل كما ورد في المصدر.',
                ];

            default:
                return null;
        }
    }

    /**
     * Extract simple fallback English concepts when a custom NotebookLM note uses non-DBMS terminology.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractFallbackConcepts(string $sourceText): array
    {
        if (! preg_match_all('/\b([A-Z][a-z]+(?:\s+[A-Z]?[a-z]+){1,2})\b/', $sourceText, $matches)) {
            return [];
        }

        $concepts = [];
        $seen = [];
        foreach ($matches[1] as $phrase) {
            $clean = trim($phrase);
            $lower = mb_strtolower($clean, 'UTF-8');
            if ($clean === '' || isset($seen[$lower]) || str_word_count($clean) > 3) {
                continue;
            }
            $seen[$lower] = true;
            $concepts[] = [
                'english_term' => $clean,
                'arabic_translation' => $clean,
                'phonetic' => null,
                'context_example' => $clean,
                'explanation' => "مفهوم ورد في مصدر الدفتر الدراسي: {$clean}.",
            ];
            if (count($concepts) >= 5) {
                break;
            }
        }

        return $concepts;
    }

    /**
     * @param  array<int, mixed>  $rawTerms
     * @return array<int, array<string, mixed>>
     */
    private function normalizeTerms(array $rawTerms): array
    {
        $normalized = [];
        foreach ($rawTerms as $row) {
            if (! is_array($row)) {
                continue;
            }

            $en = trim((string) ($row['english_term'] ?? $row['term'] ?? ''));
            $ar = trim((string) ($row['arabic_translation'] ?? $row['translation'] ?? ''));

            if ($en === '' || $ar === '') {
                continue;
            }

            $normalized[] = [
                'english_term' => $en,
                'arabic_translation' => $ar,
                'phonetic' => isset($row['phonetic']) ? (string) $row['phonetic'] : null,
                'context_example' => isset($row['context_example']) ? (string) $row['context_example'] : null,
                'explanation' => trim((string) ($row['explanation'] ?? "يشير {$en} إلى {$ar}.")),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $rawQuestions
     * @return array<int, array<string, mixed>>
     */
    private function normalizeQuestions(array $rawQuestions): array
    {
        $normalized = [];

        foreach ($rawQuestions as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawType = trim((string) ($row['type'] ?? 'multiple_choice'));
            if ($rawType === 'fill_in_the_blank') {
                $rawType = QuestionType::FillBlank->value;
            }

            $type = QuestionType::tryFrom($rawType);
            $prompt = trim((string) ($row['prompt'] ?? ''));
            $correctAnswer = $row['correct_answer'] ?? '';

            if (is_array($correctAnswer)) {
                $correctAnswer = json_encode($correctAnswer, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } else {
                $correctAnswer = trim((string) $correctAnswer);
            }

            if (! $type || $prompt === '' || $correctAnswer === '') {
                continue;
            }

            $options = $row['options'] ?? [];
            if ($type === QuestionType::WordMatching && is_array($options)) {
                $cleanPairs = [];
                foreach ($options as $key => $val) {
                    if (is_array($val) && isset($val['en'], $val['ar'])) {
                        $cleanPairs[] = ['en' => (string) $val['en'], 'ar' => (string) $val['ar']];
                    } elseif (is_string($key) && is_string($val)) {
                        $cleanPairs[] = ['en' => $key, 'ar' => $val];
                    }
                }
                $options = $cleanPairs;
            } elseif (! is_array($options)) {
                $options = [];
            }

            $normalized[] = [
                'english_term' => trim((string) ($row['english_term'] ?? '')),
                'type' => $type->value,
                'prompt' => $prompt,
                'options' => array_values($options),
                'correct_answer' => $correctAnswer,
                'hint' => isset($row['hint']) && trim((string) $row['hint']) !== '' ? trim((string) $row['hint']) : null,
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $questions
     * @param  array<string, bool>  $seenHashMap
     * @param  array<string, bool>  $seenPromptMap
     * @return array<int, array<string, mixed>>
     */
    private function filterUniqueQuestions(array $questions, array &$seenHashMap, array &$seenPromptMap): array
    {
        $unique = [];

        foreach ($questions as $row) {
            $type = (string) ($row['type'] ?? 'multiple_choice');
            $prompt = (string) ($row['prompt'] ?? '');
            $hash = Question::computeHash($type, $prompt);
            $promptKey = $this->normalizePromptKey($prompt);

            if (isset($seenHashMap[$hash]) || isset($seenPromptMap[$promptKey])) {
                continue;
            }

            $seenHashMap[$hash] = true;
            $seenPromptMap[$promptKey] = true;
            $row['question_hash'] = $hash;
            $unique[] = $row;
        }

        return $unique;
    }

    /**
     * @param  array<int, string>  $seenHashes
     * @return array<string, bool>
     */
    private function buildSeenHashMap(array $seenHashes): array
    {
        $map = [];
        foreach ($seenHashes as $hash) {
            $clean = trim((string) $hash);
            if ($clean !== '') {
                $map[$clean] = true;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>  $excludeQuestions
     * @return array<string, bool>
     */
    private function buildSeenPromptMap(array $excludeQuestions): array
    {
        $map = [];
        foreach ($excludeQuestions as $prompt) {
            $clean = $this->normalizePromptKey((string) $prompt);
            if ($clean !== '') {
                $map[$clean] = true;
            }
        }

        return $map;
    }

    private function normalizePromptKey(string $prompt): string
    {
        return preg_replace('/\s+/u', ' ', mb_strtolower(trim($prompt), 'UTF-8')) ?? '';
    }

    /**
     * @param  array<int, array<string, mixed>>  $primary
     * @param  array<int, array<string, mixed>>  $secondary
     * @return array<int, array<string, mixed>>
     */
    private function mergeTerms(array $primary, array $secondary): array
    {
        $merged = [];
        $seen = [];

        foreach ([...$primary, ...$secondary] as $row) {
            $key = mb_strtolower(trim((string) ($row['english_term'] ?? '')), 'UTF-8');
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $row;
        }

        return $merged;
    }
}
