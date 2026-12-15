<?php

namespace App\Livewire;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Services\GeminiCurriculumService;
use App\Services\LectureImportService;
use App\Services\NotebookBundleImportService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts.app')]
#[Title('استيراد المحاضرات وتوليد الأسئلة — notbooklm-exam')]
class LectureImport extends Component
{
    use WithFileUploads;

    public $pdfFile = null;

    public string $lectureText = '';

    public ?int $moduleId = null;

    public bool $createNewModule = false;

    public string $newModuleTitle = '';

    public string $newModuleTitleAr = '';

    public string $lessonTitle = '';

    public string $lessonTitleAr = '';

    public int $xpReward = 25;

    public string $notebookTitle = '';

    public string $notebookRef = '';

    public string $focusAngle = 'exam_scenarios';

    public string $difficulty = 'intermediate';

    public int $lessonsToGenerate = 2;

    public bool $useGeminiGeneration = true;

    public string $extractedSourceText = '';

    public string $importMode = 'single';

    public string $bundleNotebookTitle = '';

    public string $bundleNotebookRef = '';

    public string $bundleSummaryText = '';

    public string $bundleSourcesInput = '';

    /** @var array<int, mixed> */
    public array $bundleFiles = [];

    public int $bundleLessonsPerSource = 1;

    public string $bundleFocusAngle = 'exam_scenarios';

    public string $bundleDifficulty = 'intermediate';

    /** @var array<int, array<string, mixed>> */
    public array $importedBundlePreview = [];

    /** @var array<int, array{index: int, title: string, content: string}> */
    public array $chunks = [];

    /** @var array<int, array<string, mixed>> */
    public array $draftTerms = [];

    /** @var array<int, array<string, mixed>> */
    public array $draftQuestions = [];

    public bool $hasExtracted = false;

    public ?string $statusMessage = null;

    public ?string $errorMessage = null;

    public ?int $savedLessonId = null;

    public function mount(): void
    {
        $this->moduleId = Module::query()->orderBy('order_index')->value('id');
    }

    public function extract(LectureImportService $importService, GeminiCurriculumService $geminiService): void
    {
        $this->reset(['statusMessage', 'errorMessage', 'savedLessonId']);

        $this->validate([
            'pdfFile' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'lectureText' => ['nullable', 'string'],
        ]);

        try {
            $rawText = trim($this->lectureText);

            if ($this->pdfFile) {
                $rawText = $importService->extractTextFromUploadedFile($this->pdfFile);
            }

            if ($rawText === '') {
                $this->errorMessage = 'يرجى رفع ملف PDF يحتوي على نص قابل للاستخراج أو لصق نص المحاضرة أو ملخص NotebookLM.';

                return;
            }

            $this->extractedSourceText = $rawText;
            $prepared = $importService->prepareFromText($rawText);

            $this->chunks = $prepared['chunks'];
            $draftTerms = $prepared['terms'];
            $draftQuestions = $prepared['questions'];

            $engineLabel = 'المحلل المحلي';
            if ($this->useGeminiGeneration) {
                $geminiResult = $geminiService->generateFreshQuestions(
                    sourceText: $rawText,
                    excludeQuestions: [],
                    seenHashes: [],
                    difficulty: $this->difficulty,
                    focusAngle: $this->focusAngle,
                    count: 6,
                );

                if ($geminiResult['terms'] !== []) {
                    $draftTerms = $geminiResult['terms'];
                }
                if ($geminiResult['questions'] !== []) {
                    $draftQuestions = $geminiResult['questions'];
                }

                $engineLabel = $geminiResult['used_gemini']
                    ? 'Gemini API'
                    : 'الوضع المحلي الذكي (Fallback)';
            }

            $this->draftTerms = $draftTerms;
            $this->draftQuestions = array_map(function (array $q): array {
                if (isset($q['options']) && is_array($q['options'])) {
                    $q['options_text'] = ($q['type'] ?? '') === QuestionType::WordMatching->value
                        ? json_encode($q['options'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                        : implode(', ', $q['options']);
                } else {
                    $q['options_text'] = '';
                }

                return $q;
            }, $draftQuestions);

            if ($this->lessonTitle === '' && isset($this->chunks[0]['title'])) {
                $this->lessonTitle = $this->chunks[0]['title'];
            }
            if ($this->lessonTitleAr === '') {
                $this->lessonTitleAr = 'درس مستورد من المحاضرة';
            }

            $this->hasExtracted = true;
            $this->statusMessage = sprintf(
                'تم استخراج %d شريحة و%d مصطلح وتوليد %d سؤال عبر %s للمراجعة.',
                count($this->chunks),
                count($this->draftTerms),
                count($this->draftQuestions),
                $engineLabel,
            );
        } catch (Throwable $e) {
            $this->errorMessage = 'تعذر تحليل المصدر: '.$e->getMessage();
        }
    }

    public function generateNotebookPath(
        LectureImportService $importService,
        GeminiCurriculumService $geminiService,
    ): void {
        $this->reset(['statusMessage', 'errorMessage', 'savedLessonId']);

        $this->validate([
            'pdfFile' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'lectureText' => ['nullable', 'string'],
            'notebookTitle' => ['required', 'string', 'max:255'],
            'notebookRef' => ['nullable', 'string', 'max:255'],
            'lessonsToGenerate' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        try {
            $rawText = trim($this->lectureText);
            if ($this->pdfFile) {
                $rawText = $importService->extractTextFromUploadedFile($this->pdfFile);
            }

            if ($rawText === '') {
                $this->errorMessage = 'يرجى لصق نص مصدر NotebookLM أو رفع ملف PDF لتوليد مسار دروس متجدد.';

                return;
            }

            $result = $geminiService->createModuleFromNotebook(
                notebookTitle: $this->notebookTitle,
                sourceText: $rawText,
                notebookRef: $this->notebookRef !== '' ? $this->notebookRef : null,
                focusAngle: $this->focusAngle,
                difficulty: $this->difficulty,
                lessonCount: $this->lessonsToGenerate,
                moduleTitleEn: $this->newModuleTitle !== '' ? $this->newModuleTitle : $this->notebookTitle,
                moduleTitleAr: $this->newModuleTitleAr !== '' ? $this->newModuleTitleAr : "دفتر: {$this->notebookTitle}",
            );

            $this->savedLessonId = $result['lessons'][0]->id ?? null;
            $engine = $result['used_gemini'] ? 'Gemini API' : 'المولّد المحلي الذكي (Fallback)';

            $this->statusMessage = sprintf(
                'تم إنشاء مسار NotebookLM جديد "%s" يحتوي على %d مراحل و%d أسئلة و%d مصطلحات عبر %s.',
                $result['module']->title_ar,
                count($result['lessons']),
                $result['questions_saved'],
                $result['terms_saved'],
                $engine,
            );

            $this->reset(['lectureText', 'pdfFile', 'hasExtracted', 'chunks', 'draftTerms', 'draftQuestions']);
        } catch (Throwable $e) {
            $this->errorMessage = 'تعذر توليد مسار الدفتر: '.$e->getMessage();
        }
    }

    public function switchImportMode(string $mode): void
    {
        $this->importMode = in_array($mode, ['single', 'bundle'], true) ? $mode : 'single';
        $this->reset(['statusMessage', 'errorMessage']);
    }

    public function importNotebookBundle(NotebookBundleImportService $bundleService): void
    {
        $this->reset(['statusMessage', 'errorMessage', 'savedLessonId', 'importedBundlePreview']);

        $this->validate([
            'bundleNotebookTitle' => ['required', 'string', 'max:255'],
            'bundleNotebookRef' => ['nullable', 'string', 'max:255'],
            'bundleSummaryText' => ['nullable', 'string'],
            'bundleSourcesInput' => ['nullable', 'string'],
            'bundleFiles' => ['nullable', 'array'],
            'bundleFiles.*' => ['file', 'max:15360'],
            'bundleLessonsPerSource' => ['required', 'integer', 'min:1', 'max:3'],
        ]);

        try {
            $result = $bundleService->importBundle(
                notebookTitle: $this->bundleNotebookTitle,
                summaryText: $this->bundleSummaryText,
                sourcesInput: $this->bundleSourcesInput,
                uploadedFiles: $this->bundleFiles,
                notebookRef: $this->bundleNotebookRef !== '' ? $this->bundleNotebookRef : null,
                focusAngle: $this->bundleFocusAngle,
                difficulty: $this->bundleDifficulty,
                lessonsPerSource: $this->bundleLessonsPerSource,
            );

            $this->importedBundlePreview = array_map(fn (Module $mod): array => [
                'id' => $mod->id,
                'source_order' => $mod->source_order,
                'source_name' => $mod->source_name,
                'source_type' => $mod->source_type,
                'lessons_count' => $mod->lessons->count(),
            ], $result['modules']);

            $firstModule = $result['modules'][0] ?? null;
            $this->savedLessonId = $firstModule?->lessons->first()?->id;

            $engine = $result['used_gemini'] ? 'Gemini API' : 'المولّد الذكي المحلي (Fallback)';
            $this->statusMessage = sprintf(
                'تم استيراد دفتر «%s» وتقسيمه إلى %d مصادر مستقلة (%d دروس و%d أسئلة و%d مصطلحات) عبر %s.',
                $result['notebook']->title,
                count($result['modules']),
                $result['lessons_saved'],
                $result['questions_saved'],
                $result['terms_saved'],
                $engine,
            );

            $this->reset(['bundleSummaryText', 'bundleSourcesInput', 'bundleFiles']);
        } catch (Throwable $e) {
            $this->errorMessage = 'تعذر استيراد الدفتر وتقسيم المصادر: '.$e->getMessage();
        }
    }

    public function removeTerm(int $index): void
    {
        if (isset($this->draftTerms[$index])) {
            array_splice($this->draftTerms, $index, 1);
        }
    }

    public function removeQuestion(int $index): void
    {
        if (isset($this->draftQuestions[$index])) {
            array_splice($this->draftQuestions, $index, 1);
        }
    }

    public function addQuestion(): void
    {
        $this->draftQuestions[] = [
            'english_term' => $this->draftTerms[0]['english_term'] ?? '',
            'type' => QuestionType::MultipleChoice->value,
            'prompt' => '',
            'options_text' => '',
            'correct_answer' => '',
            'hint' => '',
        ];
    }

    public function saveDraft(LectureImportService $importService): void
    {
        $this->persistLesson($importService, publish: false);
    }

    public function publish(LectureImportService $importService): void
    {
        $this->persistLesson($importService, publish: true);
    }

    public function publishExistingLesson(int $lessonId, LectureImportService $importService): void
    {
        $lesson = Lesson::query()->findOrFail($lessonId);
        $importService->publishLesson($lesson);
        $this->statusMessage = "تم نشر الدرس \"{$lesson->title_ar}\" وأصبح متاحاً في المسار التعليمي.";
    }

    public function deleteDraftLesson(int $lessonId): void
    {
        $lesson = Lesson::query()->where('is_published', false)->findOrFail($lessonId);
        $title = $lesson->title_ar;
        $lesson->delete();
        $this->statusMessage = "تم حذف المسودة \"{$title}\".";
    }

    public function render(): View
    {
        $modules = Module::query()->orderBy('order_index')->get();
        $draftLessons = Lesson::query()
            ->where('is_published', false)
            ->with('module')
            ->withCount('questions')
            ->latest('id')
            ->get();

        return view('livewire.lecture-import', [
            'modules' => $modules,
            'draftLessons' => $draftLessons,
        ]);
    }

    private function persistLesson(LectureImportService $importService, bool $publish): void
    {
        $this->reset(['statusMessage', 'errorMessage']);

        $rules = [
            'lessonTitle' => ['required', 'string', 'max:255'],
            'lessonTitleAr' => ['required', 'string', 'max:255'],
            'xpReward' => ['required', 'integer', 'min:5', 'max:500'],
        ];

        if ($this->createNewModule) {
            $rules['newModuleTitle'] = ['required', 'string', 'max:255'];
            $rules['newModuleTitleAr'] = ['required', 'string', 'max:255'];
        } else {
            $rules['moduleId'] = ['required', 'integer', 'exists:modules,id'];
        }

        $this->validate($rules);

        if ($this->draftQuestions === []) {
            $this->errorMessage = 'يجب أن يحتوي الدرس على سؤال واحد على الأقل قبل الحفظ.';

            return;
        }

        $normalizedQuestions = array_map(function (array $q): array {
            $rawOptions = trim((string) ($q['options_text'] ?? ''));
            if (($q['type'] ?? '') === QuestionType::WordMatching->value && $rawOptions !== '') {
                $decoded = json_decode($rawOptions, true);
                $q['options'] = is_array($decoded) ? $decoded : [];
            } else {
                $q['options'] = array_values(array_filter(array_map('trim', explode(',', $rawOptions))));
            }

            return $q;
        }, $this->draftQuestions);

        $module = $this->createNewModule
            ? null
            : Module::query()->findOrFail($this->moduleId);

        $result = $importService->saveImportedLesson(
            module: $module,
            newModuleTitle: $this->newModuleTitle,
            newModuleTitleAr: $this->newModuleTitleAr,
            lessonTitle: $this->lessonTitle,
            lessonTitleAr: $this->lessonTitleAr,
            xpReward: $this->xpReward,
            termsData: $this->draftTerms,
            questionsData: $normalizedQuestions,
            publish: $publish,
            notebookTitle: $this->notebookTitle !== '' ? $this->notebookTitle : null,
            notebookRef: $this->notebookRef !== '' ? $this->notebookRef : null,
            sourceContent: $this->extractedSourceText !== '' ? $this->extractedSourceText : $this->lectureText,
            focusAngle: $this->focusAngle,
        );

        $this->savedLessonId = $result['lesson']->id;
        $this->hasExtracted = false;
        $this->chunks = [];
        $this->draftTerms = [];
        $this->draftQuestions = [];
        $this->pdfFile = null;
        $this->lectureText = '';
        $this->lessonTitle = '';
        $this->lessonTitleAr = '';

        $this->statusMessage = $publish
            ? "تم اعتماد ونشر الدرس ({$result['questions_saved']} أسئلة و{$result['terms_saved']} مصطلحات) وهو ظاهر الآن في المسار التعليمي."
            : "تم حفظ الدرس كمسودة ({$result['questions_saved']} أسئلة و{$result['terms_saved']} مصطلحات) للمراجعة قبل النشر.";
    }
}
