<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notebook;
use App\Models\Question;
use App\Models\Term;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;
use ZipArchive;

class NotebookBundleImportService
{
    public function __construct(
        private readonly LectureImportService $lectureImportService,
        private readonly GeminiCurriculumService $geminiCurriculumService,
    ) {}

    /**
     * Parse uploaded files, explicit multi-source text blocks, or a general summary + source list
     * into independent structured source definitions ready for module generation.
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return array<int, array{
     *     source_name: string,
     *     source_type: string,
     *     source_order: int,
     *     source_content: string
     * }>
     */
    public function parseSourcesInput(
        string $summaryText = '',
        string $sourcesInput = '',
        array $uploadedFiles = [],
    ): array {
        $cleanSummary = trim($summaryText);
        $cleanSourcesText = str_replace(["\r\n", "\r"], "\n", trim($sourcesInput));
        $sources = [];

        // 1. Uploaded files batch (PDF, PPTX, TXT, MD)
        foreach ($uploadedFiles as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $originalName = trim($file->getClientOriginalName()) ?: 'Uploaded Source.pdf';
            $sourceType = Module::detectSourceType($originalName);
            $extracted = $this->extractContentFromFile($file, $sourceType);

            $sources[] = [
                'source_name' => $originalName,
                'source_type' => $sourceType,
                'source_order' => count($sources) + 1,
                'source_content' => $extracted,
                'has_own_body' => trim($extracted) !== '',
            ];
        }

        // 2. Explicit text blocks or source list from textarea
        if ($cleanSourcesText !== '') {
            $parsedTextSources = $this->parseTextSourceBlocks($cleanSourcesText);
            foreach ($parsedTextSources as $row) {
                $sources[] = [
                    'source_name' => $row['source_name'],
                    'source_type' => Module::detectSourceType($row['source_name']),
                    'source_order' => count($sources) + 1,
                    'source_content' => $row['source_content'],
                    'has_own_body' => trim($row['source_content']) !== '',
                ];
            }
        }

        // 3. Fallback when only general summary was pasted with no source list
        if ($sources === [] && $cleanSummary !== '') {
            $chunks = $this->lectureImportService->splitIntoChunks($cleanSummary);
            foreach ($chunks as $idx => $chunk) {
                $sources[] = [
                    'source_name' => $chunk['title'] ?: 'Source '.($idx + 1),
                    'source_type' => 'NOTES',
                    'source_order' => $idx + 1,
                    'source_content' => $chunk['content'],
                    'has_own_body' => true,
                ];
            }
        }

        if ($sources === []) {
            return [];
        }

        // 4. Distribute general summary segments across any sources that don't yet have dedicated body text
        $needingDistribution = array_filter($sources, fn (array $s): bool => ! $s['has_own_body']);
        if ($needingDistribution !== []) {
            $distributed = $this->distributeSummaryAcrossSources($cleanSummary, $sources);
            foreach ($distributed as $idx => $assignedContent) {
                if (! $sources[$idx]['has_own_body']) {
                    $sources[$idx]['source_content'] = $assignedContent;
                }
            }
        }

        return array_map(fn (array $row): array => [
            'source_name' => $row['source_name'],
            'source_type' => $row['source_type'],
            'source_order' => $row['source_order'],
            'source_content' => trim((string) $row['source_content']) !== ''
                ? trim((string) $row['source_content'])
                : ($cleanSummary !== '' ? $cleanSummary : $row['source_name']),
        ], $sources);
    }

    /**
     * Import an entire NotebookLM bundle, creating a Notebook record and an independent Module
     * with lessons, terms, and non-repeating questions for every source inside it.
     *
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return array{
     *     notebook: Notebook,
     *     modules: array<int, Module>,
     *     lessons_saved: int,
     *     terms_saved: int,
     *     questions_saved: int,
     *     used_gemini: bool
     * }
     */
    public function importBundle(
        string $notebookTitle,
        string $summaryText = '',
        string $sourcesInput = '',
        array $uploadedFiles = [],
        ?string $notebookRef = null,
        string $focusAngle = 'exam_scenarios',
        string $difficulty = 'intermediate',
        int $lessonsPerSource = 1,
    ): array {
        $parsedSources = $this->parseSourcesInput($summaryText, $sourcesInput, $uploadedFiles);
        if ($parsedSources === []) {
            throw new InvalidArgumentException('يرجى إدخال قائمة المصادر أو ملخص الدفتر أو رفع ملفات لتوليد المسار.');
        }

        $cleanNotebookTitle = trim($notebookTitle) !== '' ? trim($notebookTitle) : 'NotebookLM Course Track';
        $lessonsPerSource = max(1, min(3, $lessonsPerSource));

        return DB::transaction(function () use (
            $cleanNotebookTitle,
            $summaryText,
            $notebookRef,
            $focusAngle,
            $difficulty,
            $lessonsPerSource,
            $parsedSources,
        ): array {
            $nextNotebookOrder = ((int) Notebook::query()->max('order_index')) + 1;
            $notebook = Notebook::query()->create([
                'title' => $cleanNotebookTitle,
                'title_ar' => Str::startsWith($cleanNotebookTitle, 'دفتر') ? $cleanNotebookTitle : "دفتر: {$cleanNotebookTitle}",
                'description' => trim($summaryText) !== '' ? Str::limit(trim($summaryText), 240) : 'مسار تعليمي مقسّم حسب مصادر الدفتر',
                'notebook_ref' => $notebookRef ? trim($notebookRef) : null,
                'summary' => trim($summaryText) !== '' ? trim($summaryText) : null,
                'is_published' => true,
                'order_index' => $nextNotebookOrder,
            ]);

            $baseModuleOrder = (int) Module::query()->max('order_index');
            $createdModules = [];
            $excludePrompts = [];
            $seenHashes = [];
            $lessonsSaved = 0;
            $termsSaved = 0;
            $questionsSaved = 0;
            $usedGemini = false;

            $angles = array_values(array_unique([
                $focusAngle,
                'core_concepts',
                'term_comparison',
                'exam_scenarios',
            ]));

            foreach ($parsedSources as $sourceIdx => $source) {
                $sourceName = $source['source_name'];
                $sourceContent = $source['source_content'];
                $excerpt = Str::limit(preg_replace('/\s+/u', ' ', $sourceContent) ?? $sourceContent, 240);

                $module = Module::query()->create([
                    'notebook_id' => $notebook->id,
                    'title' => $sourceName,
                    'title_ar' => "المصدر {$source['source_order']}: {$sourceName}",
                    'description' => "Notebook source ({$source['source_type']})",
                    'notebook_title' => $notebook->title,
                    'source_name' => $sourceName,
                    'source_type' => $source['source_type'],
                    'source_order' => $source['source_order'],
                    'source_status' => 'pending',
                    'notebook_ref' => $notebookRef ? trim($notebookRef) : null,
                    'source_content' => $sourceContent,
                    'source_excerpt' => $excerpt,
                    'order_index' => $baseModuleOrder + $sourceIdx + 1,
                    'is_published' => true,
                ]);

                for ($lessonIdx = 0; $lessonIdx < $lessonsPerSource; $lessonIdx++) {
                    $angle = $angles[$lessonIdx % count($angles)];
                    $angleLabel = GeminiCurriculumService::FOCUS_ANGLES[$angle] ?? $angle;

                    $generated = $this->geminiCurriculumService->generateFreshQuestions(
                        sourceText: "Source: {$sourceName}\n{$sourceContent}",
                        excludeQuestions: $excludePrompts,
                        seenHashes: $seenHashes,
                        difficulty: $difficulty,
                        focusAngle: $angle,
                        count: 4,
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
                        'title' => pathinfo($sourceName, PATHINFO_FILENAME).' — '.Str::headline($angle),
                        'title_ar' => $lessonsPerSource > 1
                            ? sprintf('المرحلة %d (%s) — %s', $lessonIdx + 1, $angleLabel, Str::limit($sourceName, 40))
                            : "تدريب المصدر: {$sourceName}",
                        'order_index' => $lessonIdx + 1,
                        'xp_reward' => 20 + ($lessonIdx * 5),
                        'source_excerpt' => $excerpt,
                        'focus_angle' => $angle,
                        'is_published' => true,
                    ]);
                    $lessonsSaved++;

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
                }

                $createdModules[] = $module->fresh(['lessons']);
            }

            return [
                'notebook' => $notebook,
                'modules' => $createdModules,
                'lessons_saved' => $lessonsSaved,
                'terms_saved' => $termsSaved,
                'questions_saved' => $questionsSaved,
                'used_gemini' => $usedGemini,
            ];
        });
    }

    /**
     * @return array<int, array{source_name: string, source_content: string}>
     */
    private function parseTextSourceBlocks(string $sourcesText): array
    {
        // Format 1: Explicit block markers like "=== Source: ch1.pdf ===" or "--- ch1.pdf ---"
        if (preg_match('/^\s*(?:===|---)\s*(?:Source:|المصدر:)?\s*(.+?)\s*(?:===|---)?\s*$/mu', $sourcesText)) {
            $lines = explode("\n", $sourcesText);
            $blocks = [];
            $currentTitle = null;
            $currentLines = [];

            foreach ($lines as $line) {
                if (preg_match('/^\s*(?:===|---)\s*(?:Source:|المصدر:)?\s*(.+?)\s*(?:===|---)?\s*$/u', $line, $m) && trim($m[1]) !== '') {
                    if ($currentTitle !== null) {
                        $blocks[] = [
                            'source_name' => $currentTitle,
                            'source_content' => trim(implode("\n", $currentLines)),
                        ];
                    }
                    $currentTitle = trim($m[1], " \t=-");
                    $currentLines = [];
                } elseif ($currentTitle !== null) {
                    $currentLines[] = $line;
                }
            }

            if ($currentTitle !== null) {
                $blocks[] = [
                    'source_name' => $currentTitle,
                    'source_content' => trim(implode("\n", $currentLines)),
                ];
            }

            if ($blocks !== []) {
                return $blocks;
            }
        }

        // Format 2: Line list of sources (e.g. filenames or "Source Title: inline notes") or source headers followed by body lines
        $lines = explode("\n", $sourcesText);
        $blocks = [];
        $currentTitle = null;
        $currentLines = [];

        foreach ($lines as $rawLine) {
            $trimmed = trim($rawLine);
            if ($trimmed === '') {
                continue;
            }

            $stripped = preg_replace('/^\s*(?:\d+[.)\-]\s*|[•\-\*]\s+)/u', '', $trimmed) ?? $trimmed;

            $looksLikeSourceHeader = $this->looksLikeSourceTitle($stripped)
                || ($currentTitle === null);

            if ($looksLikeSourceHeader) {
                if ($currentTitle !== null) {
                    $blocks[] = [
                        'source_name' => $currentTitle,
                        'source_content' => trim(implode("\n", $currentLines)),
                    ];
                }

                // Support "filename.pdf | notes..." or "filename.pdf :: notes..."
                if (preg_match('/^(.+?\.(?:pdf|pptx?|docx?|txt|md))\s*(?:\||::|-)\s*(.+)$/iu', $stripped, $inline)) {
                    $currentTitle = trim($inline[1]);
                    $currentLines = [trim($inline[2])];
                } else {
                    $currentTitle = $stripped;
                    $currentLines = [];
                }
            } else {
                $currentLines[] = $trimmed;
            }
        }

        if ($currentTitle !== null) {
            $blocks[] = [
                'source_name' => $currentTitle,
                'source_content' => trim(implode("\n", $currentLines)),
            ];
        }

        return $blocks;
    }

    private function looksLikeSourceTitle(string $line): bool
    {
        if (preg_match('/\.(?:pdf|pptx?|docx?|txt|md)\b/i', $line)) {
            return true;
        }

        if (preg_match('/^(?:Source|المصدر|المحاضرة|Lecture|Lec\s*\d+|Ch\s*\d+|Chapter\s*\d+)/iu', $line)) {
            return mb_strlen($line, 'UTF-8') <= 100;
        }

        return mb_strlen($line, 'UTF-8') <= 60 && ! preg_match('/[.!?]$/', $line);
    }

    /**
     * Distribute a general notebook summary across multiple listed sources so each source gets distinct context.
     *
     * @param  array<int, array<string, mixed>>  $sources
     * @return array<int, string>
     */
    private function distributeSummaryAcrossSources(string $summaryText, array $sources): array
    {
        $assigned = [];
        if ($summaryText === '') {
            foreach ($sources as $idx => $source) {
                $assigned[$idx] = (string) $source['source_name'];
            }

            return $assigned;
        }

        $chunks = $this->lectureImportService->splitIntoChunks($summaryText);
        if (count($chunks) <= 1) {
            $sentences = array_values(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+|\n+/u', $summaryText) ?: [])));
            if (count($sentences) > 1) {
                $chunks = array_map(fn (string $s, int $i): array => ['index' => $i + 1, 'title' => "Part {$i}", 'content' => $s], $sentences, array_keys($sentences));
            }
        }

        if ($chunks === []) {
            foreach ($sources as $idx => $source) {
                $assigned[$idx] = $summaryText;
            }

            return $assigned;
        }

        $usedChunks = [];

        // Pass 1: Affinity match chunk content with source name keywords (e.g. ch1, Lec07, المحاضرة الثالثة)
        foreach ($sources as $idx => $source) {
            if ($source['has_own_body']) {
                continue;
            }

            $tokens = $this->extractMatchingTokens((string) $source['source_name']);
            foreach ($chunks as $chunkIdx => $chunk) {
                if (isset($usedChunks[$chunkIdx])) {
                    continue;
                }
                foreach ($tokens as $tok) {
                    if (mb_stripos($chunk['content'], $tok, 0, 'UTF-8') !== false) {
                        $assigned[$idx] = $chunk['content'];
                        $usedChunks[$chunkIdx] = true;
                        break 2;
                    }
                }
            }
        }

        // Pass 2: Round-robin remaining chunks cleanly across remaining sources
        $remainingChunkIndices = array_values(array_diff(array_keys($chunks), array_keys($usedChunks)));
        $cursor = 0;

        foreach ($sources as $idx => $source) {
            if ($source['has_own_body'] || isset($assigned[$idx])) {
                continue;
            }

            if ($remainingChunkIndices !== []) {
                $chunkIndex = $remainingChunkIndices[$cursor % count($remainingChunkIndices)];
                $cursor++;
                $assigned[$idx] = $chunks[$chunkIndex]['content'];
            } else {
                $chunkIndex = $idx % count($chunks);
                $assigned[$idx] = $chunks[$chunkIndex]['content'];
            }
        }

        return $assigned;
    }

    /**
     * @return array<int, string>
     */
    private function extractMatchingTokens(string $sourceName): array
    {
        $base = pathinfo($sourceName, PATHINFO_FILENAME);
        $parts = preg_split('/[\s_\-().]+/u', $base) ?: [];

        return array_values(array_filter($parts, function (string $part): bool {
            $clean = trim($part);

            return mb_strlen($clean, 'UTF-8') >= 2 && $clean !== 'نسخة';
        }));
    }

    private function extractContentFromFile(UploadedFile $file, string $sourceType): string
    {
        try {
            if ($sourceType === 'PDF') {
                return $this->lectureImportService->extractTextFromUploadedFile($file);
            }

            if ($sourceType === 'PPTX' && class_exists(ZipArchive::class)) {
                $zip = new ZipArchive;
                if ($zip->open($file->getRealPath()) === true) {
                    $texts = [];
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $statName = (string) $zip->getNameIndex($i);
                        if (preg_match('#^ppt/slides/slide\d+\.xml$#i', $statName)) {
                            $xml = (string) $zip->getFromIndex($i);
                            $stripped = trim(strip_tags(str_replace('</a:t>', ' ', $xml)));
                            if ($stripped !== '') {
                                $texts[] = preg_replace('/\s+/u', ' ', $stripped) ?? $stripped;
                            }
                        }
                    }
                    $zip->close();

                    if ($texts !== []) {
                        return implode("\n\n", $texts);
                    }
                }
            }

            if ($sourceType === 'TEXT') {
                return trim((string) file_get_contents($file->getRealPath()));
            }
        } catch (Throwable) {
            return '';
        }

        return '';
    }
}
