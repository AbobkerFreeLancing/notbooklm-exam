<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Throwable;

class LectureImportService
{
    public function __construct(
        private readonly QuestionGeneratorService $questionGeneratorService,
    ) {}

    /**
     * Extract text from a PDF file path, preserving page boundaries for slide chunking.
     */
    public function extractTextFromPdf(string $filePath): string
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('PDF file not found.');
        }

        try {
            $parser = new Parser;
            $pdf = $parser->parseFile($filePath);
            $pages = $pdf->getPages();

            if ($pages !== []) {
                $pageTexts = array_map(
                    fn ($page): string => trim($page->getText()),
                    $pages,
                );

                $joined = trim(implode("\f", array_filter($pageTexts, fn (string $t): bool => $t !== '')));
                if ($joined !== '') {
                    return $joined;
                }
            }

            return trim($pdf->getText());
        } catch (Throwable $e) {
            throw new RuntimeException('Unable to extract text from PDF: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Extract text from an uploaded PDF file.
     */
    public function extractTextFromUploadedFile(UploadedFile $file): string
    {
        return $this->extractTextFromPdf($file->getRealPath());
    }

    /**
     * Split raw lecture text into structured slide/section chunks.
     *
     * @return array<int, array{index: int, title: string, content: string}>
     */
    public function splitIntoChunks(string $rawText): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($rawText));
        if ($normalized === '') {
            return [];
        }

        if (str_contains($normalized, "\f")) {
            $rawSegments = explode("\f", $normalized);
        } elseif (preg_match('/^\s*(?:---+|===+|Slide\s+\d+\b)/im', $normalized)) {
            $rawSegments = preg_split('/^\s*(?:---+|===+)\s*$/m', $normalized) ?: [$normalized];
        } else {
            $rawSegments = preg_split('/\n{2,}/', $normalized) ?: [$normalized];
        }

        $chunks = [];
        foreach ($rawSegments as $segment) {
            $clean = trim($segment);
            if ($clean === '') {
                continue;
            }

            $lines = array_values(array_filter(array_map('trim', explode("\n", $clean))));
            $firstLine = $lines[0] ?? 'Slide';
            $title = Str::limit($firstLine, 80, '');

            $chunks[] = [
                'index' => count($chunks) + 1,
                'title' => $title,
                'content' => $clean,
            ];
        }

        return $chunks;
    }

    /**
     * Extract technical English terms, Arabic translations, and explanations from lecture chunks.
     *
     * @param  array<int, array{index: int, title: string, content: string}>  $chunks
     * @return array<int, array{
     *     english_term: string,
     *     arabic_translation: string,
     *     phonetic: string|null,
     *     context_example: string,
     *     explanation: string
     * }>
     */
    public function extractTermsFromChunks(array $chunks): array
    {
        $dictionary = $this->technicalDictionary();
        $dbTerms = Term::query()->get()->keyBy(fn (Term $t): string => mb_strtolower($t->english_term));

        $extracted = [];
        $seen = [];

        $fullText = implode("\n", array_column($chunks, 'content'));

        // 1. Match known DBMS / CS technical terms present in the lecture text
        foreach ($dictionary as $key => $entry) {
            if (preg_match('/\b'.preg_quote($entry['english_term'], '/').'\b/i', $fullText)) {
                $seen[$key] = true;
                $context = $this->extractSentence($fullText, $entry['english_term']) ?? $entry['context_example'];
                $extracted[] = [
                    'term' => $entry['english_term'],
                    'english_term' => $entry['english_term'],
                    'translation' => $entry['arabic_translation'],
                    'arabic_translation' => $entry['arabic_translation'],
                    'phonetic' => $entry['phonetic'],
                    'context_example' => $context,
                    'explanation' => $entry['explanation'],
                ];
            }
        }

        // 2. Match any existing database terms mentioned in the text
        foreach ($dbTerms as $lowerKey => $dbTerm) {
            if (isset($seen[$lowerKey])) {
                continue;
            }

            if (preg_match('/\b'.preg_quote($dbTerm->english_term, '/').'\b/i', $fullText)) {
                $seen[$lowerKey] = true;
                $explanation = $dbTerm->explanation ?: "المصطلح {$dbTerm->english_term} يعني {$dbTerm->arabic_translation}.";
                $extracted[] = [
                    'term' => $dbTerm->english_term,
                    'english_term' => $dbTerm->english_term,
                    'translation' => $dbTerm->arabic_translation,
                    'arabic_translation' => $dbTerm->arabic_translation,
                    'phonetic' => $dbTerm->phonetic,
                    'context_example' => $this->extractSentence($fullText, $dbTerm->english_term) ?? ($dbTerm->context_example ?? ''),
                    'explanation' => $explanation,
                ];
            }
        }

        // 3. Extract explicit "Term: definition" or bulleted "Term - definition" lines from slides
        foreach ($chunks as $chunk) {
            $lines = explode("\n", $chunk['content']);
            foreach ($lines as $line) {
                $cleanLine = preg_replace('/^\s*[•\-\*]\s*/u', '', trim($line)) ?? trim($line);
                if (preg_match('/^\s*([A-Z][A-Za-z0-9\-\s]{2,40}?)\s*(?::|-|–|—)\s+(.{10,})$/u', $cleanLine, $matches)) {
                    $candidate = trim($matches[1]);
                    $definition = trim($matches[2]);
                    $lowerKey = mb_strtolower($candidate);

                    if (isset($seen[$lowerKey]) || str_word_count($candidate) > 4) {
                        continue;
                    }

                    $seen[$lowerKey] = true;
                    $extracted[] = [
                        'term' => $candidate,
                        'english_term' => $candidate,
                        'translation' => $candidate,
                        'arabic_translation' => $candidate,
                        'phonetic' => null,
                        'context_example' => "{$candidate}: {$definition}",
                        'explanation' => Str::limit($definition, 160),
                    ];
                }
            }
        }

        return array_slice($extracted, 0, 12);
    }

    /**
     * Parse raw lecture text into previewable chunks, terms, and draft generated questions.
     *
     * @return array{
     *     chunks: array<int, array{index: int, title: string, content: string}>,
     *     terms: array<int, array<string, mixed>>,
     *     questions: array<int, array<string, mixed>>
     * }
     */
    public function prepareFromText(string $rawText): array
    {
        $chunks = $this->splitIntoChunks($rawText);
        $terms = $this->extractTermsFromChunks($chunks);
        $questions = $this->questionGeneratorService->generateDraftQuestions($chunks, $terms);

        return [
            'chunks' => $chunks,
            'terms' => $terms,
            'questions' => $questions,
        ];
    }

    /**
     * Persist reviewed terms and questions into a Module and Lesson (draft or published).
     *
     * @param  array<int, array<string, mixed>>  $termsData
     * @param  array<int, array<string, mixed>>  $questionsData
     * @return array{module: Module, lesson: Lesson, terms_saved: int, questions_saved: int}
     */
    public function saveImportedLesson(
        ?Module $module,
        ?string $newModuleTitle,
        ?string $newModuleTitleAr,
        string $lessonTitle,
        string $lessonTitleAr,
        int $xpReward,
        array $termsData,
        array $questionsData,
        bool $publish = false,
        ?string $notebookTitle = null,
        ?string $notebookRef = null,
        ?string $sourceContent = null,
        ?string $focusAngle = null,
    ): array {
        return DB::transaction(function () use (
            $module,
            $newModuleTitle,
            $newModuleTitleAr,
            $lessonTitle,
            $lessonTitleAr,
            $xpReward,
            $termsData,
            $questionsData,
            $publish,
            $notebookTitle,
            $notebookRef,
            $sourceContent,
            $focusAngle,
        ): array {
            $cleanSource = trim((string) $sourceContent);
            $excerpt = $cleanSource !== ''
                ? Str::limit(preg_replace('/\s+/u', ' ', $cleanSource) ?? $cleanSource, 280)
                : null;

            if (! $module) {
                $nextModuleOrder = ((int) Module::query()->max('order_index')) + 1;
                $module = Module::query()->create([
                    'title' => trim((string) $newModuleTitle) ?: 'New Module',
                    'title_ar' => trim((string) $newModuleTitleAr) ?: 'وحدة جديدة',
                    'description' => 'Imported from lecture document.',
                    'notebook_title' => trim((string) $notebookTitle) ?: null,
                    'notebook_ref' => trim((string) $notebookRef) ?: null,
                    'source_content' => $cleanSource !== '' ? $cleanSource : null,
                    'source_excerpt' => $excerpt,
                    'order_index' => $nextModuleOrder,
                    'is_published' => true,
                ]);
            } else {
                $dirty = false;
                if ($notebookTitle && ! $module->notebook_title) {
                    $module->notebook_title = trim($notebookTitle);
                    $dirty = true;
                }
                if ($notebookRef && ! $module->notebook_ref) {
                    $module->notebook_ref = trim($notebookRef);
                    $dirty = true;
                }
                if ($cleanSource !== '' && ! $module->source_content) {
                    $module->source_content = $cleanSource;
                    $module->source_excerpt = $excerpt;
                    $dirty = true;
                }
                if ($dirty) {
                    $module->save();
                }
            }

            $nextLessonOrder = ((int) $module->lessons()->max('order_index')) + 1;
            $lesson = Lesson::query()->create([
                'module_id' => $module->id,
                'title' => trim($lessonTitle),
                'title_ar' => trim($lessonTitleAr),
                'order_index' => $nextLessonOrder,
                'xp_reward' => max(5, $xpReward),
                'source_excerpt' => $excerpt,
                'focus_angle' => $focusAngle,
                'is_published' => $publish,
            ]);

            $termsByEnglish = [];
            $termsSaved = 0;

            foreach ($termsData as $termRow) {
                $english = trim((string) ($termRow['english_term'] ?? $termRow['term'] ?? ''));
                $arabic = trim((string) ($termRow['arabic_translation'] ?? $termRow['translation'] ?? ''));

                if ($english === '' || $arabic === '') {
                    continue;
                }

                $term = Term::query()->firstOrCreate(
                    [
                        'module_id' => $module->id,
                        'english_term' => $english,
                    ],
                    [
                        'arabic_translation' => $arabic,
                        'explanation' => $termRow['explanation'] ?? null,
                        'phonetic' => $termRow['phonetic'] ?? null,
                        'context_example' => $termRow['context_example'] ?? null,
                    ],
                );

                if ($term->explanation === null && ! empty($termRow['explanation'])) {
                    $term->explanation = (string) $termRow['explanation'];
                    $term->save();
                }

                $termsByEnglish[mb_strtolower($english)] = $term;
                $termsSaved++;
            }

            $questionsSaved = 0;
            $seenQuestionSignatures = [];

            foreach ($questionsData as $index => $qRow) {
                $prompt = trim((string) ($qRow['prompt'] ?? ''));
                $correctAnswer = trim((string) ($qRow['correct_answer'] ?? ''));

                if ($prompt === '' || $correctAnswer === '') {
                    continue;
                }

                $rawType = (string) ($qRow['type'] ?? QuestionType::MultipleChoice->value);
                if ($rawType === 'fill_in_the_blank') {
                    $rawType = QuestionType::FillBlank->value;
                }

                $type = QuestionType::tryFrom($rawType) ?? QuestionType::MultipleChoice;
                $signature = QuestionGeneratorService::questionSignature($type->value, $prompt);
                if (isset($seenQuestionSignatures[$signature])) {
                    continue;
                }
                $seenQuestionSignatures[$signature] = true;
                $englishKey = mb_strtolower(trim((string) ($qRow['english_term'] ?? '')));
                $termId = $termsByEnglish[$englishKey]->id ?? null;

                $options = $qRow['options'] ?? null;
                if (is_string($options)) {
                    $options = array_values(array_filter(array_map('trim', explode(',', $options))));
                }

                Question::query()->create([
                    'lesson_id' => $lesson->id,
                    'term_id' => $termId,
                    'type' => $type,
                    'prompt' => $prompt,
                    'options' => is_array($options) && $options !== [] ? array_values($options) : null,
                    'correct_answer' => $correctAnswer,
                    'hint' => isset($qRow['hint']) && trim((string) $qRow['hint']) !== '' ? trim((string) $qRow['hint']) : null,
                    'order_index' => $index + 1,
                ]);

                $questionsSaved++;
            }

            return [
                'module' => $module,
                'lesson' => $lesson,
                'terms_saved' => $termsSaved,
                'questions_saved' => $questionsSaved,
            ];
        });
    }

    public function publishLesson(Lesson $lesson): Lesson
    {
        $lesson->is_published = true;
        $lesson->save();

        return $lesson;
    }

    private function extractSentence(string $text, string $term): ?string
    {
        $sentences = preg_split('/(?<=[.!?])\s+|\n+/u', $text) ?: [];
        foreach ($sentences as $sentence) {
            $clean = trim($sentence);
            if ($clean !== '' && stripos($clean, $term) !== false && mb_strlen($clean) <= 240) {
                return $clean;
            }
        }

        return null;
    }

    /**
     * Built-in bilingual DBMS dictionary for instant extraction from English lecture PDFs.
     *
     * @return array<string, array{english_term: string, arabic_translation: string, phonetic: string|null, context_example: string, explanation: string}>
     */
    private function technicalDictionary(): array
    {
        $entries = [
            [
                'english_term' => 'Two-tier architecture',
                'arabic_translation' => 'المعمارية ثنائية الطبقات',
                'phonetic' => 'tuː-tɪər ˈɑːrkɪtektʃər',
                'context_example' => 'A two-tier architecture connects client applications directly to the database server.',
                'explanation' => 'تربط واجهة العميل مباشرة بخادم قاعدة البيانات دون طبقة وسيطة.',
            ],
            [
                'english_term' => 'Three-tier architecture',
                'arabic_translation' => 'المعمارية ثلاثية الطبقات',
                'phonetic' => 'θriː-tɪər ˈɑːrkɪtektʃər',
                'context_example' => 'A three-tier architecture adds an application server between the client and the DBMS.',
                'explanation' => 'تضيف خادم تطبيقات بين واجهة المستخدم وقاعدة البيانات.',
            ],
            [
                'english_term' => 'Concurrency control',
                'arabic_translation' => 'التحكم في التزامن',
                'phonetic' => 'kənˈkʌrənsi kənˈtroʊl',
                'context_example' => 'Concurrency control coordinates simultaneous transactions to preserve consistency.',
                'explanation' => 'آلية لتنظيم المعاملات المتزامنة ومنع تعارض البيانات.',
            ],
            [
                'english_term' => 'Schema definition',
                'arabic_translation' => 'تعريف المخطط',
                'phonetic' => 'ˈskiːmə ˌdefɪˈnɪʃən',
                'context_example' => 'Schema definition specifies tables, columns, and integrity constraints.',
                'explanation' => 'وصف البنية المنطقية للجداول والأعمدة والقيود في قاعدة البيانات.',
            ],
            [
                'english_term' => 'Data independence',
                'arabic_translation' => 'استقلالية البيانات',
                'phonetic' => 'ˈdeɪtə ˌɪndɪˈpendəns',
                'context_example' => 'Data independence allows changing storage structures without rewriting applications.',
                'explanation' => 'القدرة على تعديل مستوى التخزين أو المخطط دون التأثير على البرامج.',
            ],
            [
                'english_term' => 'Database Administrator',
                'arabic_translation' => 'مدير قاعدة البيانات',
                'phonetic' => 'ˈdeɪtəbeɪs ədˈmɪnɪstreɪtər',
                'context_example' => 'The Database Administrator oversees security, backups, and performance tuning.',
                'explanation' => 'المسؤول عن إدارة الصلاحيات والنسخ الاحتياطي وضبط الأداء.',
            ],
            [
                'english_term' => 'Primary key',
                'arabic_translation' => 'المفتاح الأساسي',
                'phonetic' => 'ˈpraɪmeri kiː',
                'context_example' => 'A primary key uniquely identifies each row in a relational table.',
                'explanation' => 'عمود أو مجموعة أعمدة تميز كل صف بشكل فريد ولا تقبل التكرار أو NULL.',
            ],
            [
                'english_term' => 'Foreign key',
                'arabic_translation' => 'المفتاح الأجنبي',
                'phonetic' => 'ˈfɔːrən kiː',
                'context_example' => 'A foreign key enforces referential integrity between two related tables.',
                'explanation' => 'حقل يربط جدولاً بآخر ويحافظ على التكامل المرجعي بينهما.',
            ],
            [
                'english_term' => 'Relational model',
                'arabic_translation' => 'النموذج العلائقي',
                'phonetic' => 'rɪˈleɪʃənəl ˈmɑːdəl',
                'context_example' => 'The relational model organizes data into tables consisting of rows and columns.',
                'explanation' => 'نموذج يمثل البيانات في صورة جداول وعلاقات بينها.',
            ],
            [
                'english_term' => 'Query optimizer',
                'arabic_translation' => 'مُحسّن الاستعلامات',
                'phonetic' => 'ˈkwɪri ˈɑːptɪmaɪzər',
                'context_example' => 'The query optimizer selects the fastest execution plan for an SQL query.',
                'explanation' => 'مكون يختار أسرع خطة لتنفيذ استعلام SQL بأقل تكلفة.',
            ],
            [
                'english_term' => 'Normalization',
                'arabic_translation' => 'التطبيع',
                'phonetic' => 'ˌnɔːrməlaɪˈzeɪʃən',
                'context_example' => 'Normalization reduces data redundancy and prevents update anomalies.',
                'explanation' => 'عملية تنظيم الجداول لتقليل التكرار ومنع شذوذ التحديث.',
            ],
            [
                'english_term' => 'Deadlock',
                'arabic_translation' => 'الجمود المتبادل',
                'phonetic' => 'ˈdedlɑːk',
                'context_example' => 'A deadlock occurs when two transactions wait indefinitely for each other to release locks.',
                'explanation' => 'حالة انتظار متبادل بين معاملتين تمنع استمرار أي منهما.',
            ],
            [
                'english_term' => 'Indexing',
                'arabic_translation' => 'الفهرسة',
                'phonetic' => 'ˈɪndeksɪŋ',
                'context_example' => 'Indexing speeds up data retrieval operations on large database tables.',
                'explanation' => 'إنشاء بنية بحث مساعدة لتسريع استرجاع الصفوف دون مسح الجدول كاملاً.',
            ],
            [
                'english_term' => 'Atomicity',
                'arabic_translation' => 'الذرية',
                'phonetic' => 'ˌætəˈmɪsəti',
                'context_example' => 'Atomicity guarantees that a transaction executes completely or rolls back entirely.',
                'explanation' => 'مبدأ الكل أو لا شيء في تنفيذ المعاملة.',
            ],
            [
                'english_term' => 'Sequential access',
                'arabic_translation' => 'الوصول المتسلسل',
                'phonetic' => 'sɪˈkwenʃəl ˈækses',
                'context_example' => 'Sequential access reads stored records one after another in physical order.',
                'explanation' => 'قراءة السجلات بالترتيب الواحد تلو الآخر كما في الأشرطة المغناطيسية.',
            ],
        ];

        $map = [];
        foreach ($entries as $entry) {
            $map[mb_strtolower($entry['english_term'])] = $entry;
        }

        return $map;
    }
}
