<?php

namespace App\Livewire;

use App\Models\Term;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use App\Services\WordDictionaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('قصص أكاديمية — notbooklm-exam')]
class AcademicStories extends Component
{
    public int $selectedStoryIndex = 0;

    public string $selectedOption = '';

    public bool $answered = false;

    public bool $isCorrect = false;

    public int $xpAwarded = 0;

    /** @var array{word: string, translation: string, explanation: string}|null */
    public ?array $inspectedWord = null;

    public function selectStory(int $index): void
    {
        $this->selectedStoryIndex = $index;
        $this->reset(['selectedOption', 'answered', 'isCorrect', 'xpAwarded', 'inspectedWord']);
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

    public function submitComprehension(
        string $option,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        if ($this->answered) {
            return;
        }

        $stories = $this->stories();
        $story = $stories[$this->selectedStoryIndex] ?? $stories[0];

        $this->selectedOption = $option;
        $this->answered = true;
        $this->isCorrect = $option === $story['question']['correct'];

        $user = Auth::user();
        if ($user) {
            $xp = $this->isCorrect ? 25 : 10;
            $gamificationService->awardXp($user, $xp);
            $gamificationService->updateStreak($user);
            $this->xpAwarded = $xp;

            foreach ($story['terms'] as $englishTerm) {
                $term = Term::query()->where('english_term', $englishTerm)->first();
                if ($term) {
                    $spacedRepetitionService->recordReview($user, $term, $this->isCorrect ? 3 : 1);
                }
            }

            $this->dispatch('stats-updated');
        }
    }

    public function render(WordDictionaryService $dictionaryService): View
    {
        $stories = $this->stories();
        $activeStory = $stories[$this->selectedStoryIndex] ?? $stories[0];

        $tokenizedLines = array_map(function (array $line) use ($dictionaryService): array {
            $line['tokens'] = $dictionaryService->tokenizeForDisplay($line['en']);

            return $line;
        }, $activeStory['lines']);

        return view('livewire.academic-stories', [
            'stories' => $stories,
            'activeStory' => $activeStory,
            'tokenizedLines' => $tokenizedLines,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stories(): array
    {
        return [
            [
                'title' => 'Primary Key vs Foreign Key',
                'title_ar' => 'حوار المراجعة: المفتاح الأساسي والأجنبي',
                'subtitle' => 'طالبة تناقش زميلها قبل اختبار تصميم الجداول العلائقية',
                'terms' => ['Primary key', 'Foreign key', 'Relational model'],
                'lines' => [
                    [
                        'speaker' => 'سارة (طالبة)',
                        'en' => 'Why does the STUDENTS table need a Primary key?',
                        'ar' => 'لماذا يحتاج جدول الطلاب إلى مفتاح أساسي؟',
                    ],
                    [
                        'speaker' => 'كريم (زميل الدراسة)',
                        'en' => 'Because a primary key uniquely identifies each row and prevents duplicate records.',
                        'ar' => 'لأن المفتاح الأساسي يميز كل صف بشكل فريد ويمنع تكرار السجلات.',
                    ],
                    [
                        'speaker' => 'سارة (طالبة)',
                        'en' => 'And how does ENROLLMENTS connect back to STUDENTS?',
                        'ar' => 'وكيف يرتبط جدول التسجيلات بجدول الطلاب؟',
                    ],
                    [
                        'speaker' => 'كريم (زميل الدراسة)',
                        'en' => 'A foreign key links the two tables and enforces referential integrity.',
                        'ar' => 'المفتاح الأجنبي يربط الجدولين ويفرض التكامل المرجعي.',
                    ],
                ],
                'question' => [
                    'prompt' => 'بناءً على الحوار، ما الوظيفة الدقيقة للمفتاح الأجنبي (Foreign Key) في الامتحان؟',
                    'options' => [
                        'ربط جدولين وفرض التكامل المرجعي (Referential Integrity)',
                        'تخزين البيانات على الأشرطة المغناطيسية',
                        'تشغيل معمارية الطبقتين فقط',
                        'حذف السجلات المكررة تلقائياً بدون قيود',
                    ],
                    'correct' => 'ربط جدولين وفرض التكامل المرجعي (Referential Integrity)',
                ],
            ],
            [
                'title' => 'Two-Tier vs Three-Tier Architecture',
                'title_ar' => 'حوار المختبر: المعمارية ثنائية وثلاثية الطبقات',
                'subtitle' => 'مناقشة معمارية الأنظمة الحديثة وتطبيقات الويب',
                'terms' => ['Two-tier architecture', 'Three-tier architecture', 'Concurrency control'],
                'lines' => [
                    [
                        'speaker' => 'طارق',
                        'en' => 'In a two-tier architecture, the client connects directly to the database server.',
                        'ar' => 'في المعمارية ثنائية الطبقات، يتصل العميل مباشرة بخادم قاعدة البيانات.',
                    ],
                    [
                        'speaker' => 'ندى',
                        'en' => 'True, whereas a three-tier architecture adds an application server between them.',
                        'ar' => 'صحيح، بينما تضيف المعمارية ثلاثية الطبقات خادم تطبيقات بينهما.',
                    ],
                    [
                        'speaker' => 'طارق',
                        'en' => 'That middle layer protects security and coordinates concurrency control across users.',
                        'ar' => 'تلك الطبقة الوسطى تحمي الأمن وتنسق التحكم في التزامن بين المستخدمين.',
                    ],
                ],
                'question' => [
                    'prompt' => 'ما المكون الذي تفصل به المعمارية ثلاثية الطبقات العميل عن قاعدة البيانات؟',
                    'options' => [
                        'Application Server (خادم التطبيقات)',
                        'Magnetic Tape (الشريط المغناطيسي)',
                        'Sequential File (الملف التسلسلي)',
                        'Primary Index (الفهرس الأساسي)',
                    ],
                    'correct' => 'Application Server (خادم التطبيقات)',
                ],
            ],
        ];
    }
}
