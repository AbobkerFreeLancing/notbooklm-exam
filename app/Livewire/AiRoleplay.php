<?php

namespace App\Livewire;

use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المحادثة الذكية — notbooklm-exam')]
class AiRoleplay extends Component
{
    public int $scenarioIndex = 0;

    public int $stepIndex = 0;

    public string $userMessage = '';

    public bool $showHint = false;

    public bool $completed = false;

    public int $xpAwarded = 0;

    /** @var array<int, array{sender: string, text: string, en_text?: string}> */
    public array $messages = [];

    public function mount(): void
    {
        $this->loadScenario(0);
    }

    public function selectScenario(int $index): void
    {
        $this->loadScenario($index);
    }

    public function toggleHint(): void
    {
        $this->showHint = ! $this->showHint;
    }

    public function sendReply(GamificationService $gamificationService): void
    {
        $reply = trim($this->userMessage);
        if ($reply === '' || $this->completed) {
            return;
        }

        $scenarios = $this->scenarios();
        $scenario = $scenarios[$this->scenarioIndex] ?? $scenarios[0];
        $turns = $scenario['turns'];
        $currentTurn = $turns[$this->stepIndex] ?? null;

        if (! $currentTurn) {
            return;
        }

        $this->messages[] = [
            'sender' => 'student',
            'text' => $reply,
        ];

        $this->userMessage = '';
        $this->showHint = false;

        $matched = false;
        foreach ($currentTurn['keywords'] as $kw) {
            if (mb_stripos($reply, $kw) !== false) {
                $matched = true;
                break;
            }
        }

        $this->messages[] = [
            'sender' => 'tutor',
            'text' => $matched ? $currentTurn['feedback_good'] : $currentTurn['feedback_guide'],
            'en_text' => $currentTurn['feedback_en'],
        ];

        if ($this->stepIndex + 1 < count($turns)) {
            $this->stepIndex++;
            $nextTurn = $turns[$this->stepIndex];
            $this->messages[] = [
                'sender' => 'tutor',
                'text' => $nextTurn['prompt_ar'],
                'en_text' => $nextTurn['prompt_en'],
            ];

            return;
        }

        $this->completed = true;
        if ($user = Auth::user()) {
            $gamificationService->awardXp($user, 20);
            $gamificationService->updateStreak($user);
            $this->xpAwarded = 20;
            $this->dispatch('stats-updated');
        }
    }

    public function render(): View
    {
        $scenarios = $this->scenarios();
        $activeScenario = $scenarios[$this->scenarioIndex] ?? $scenarios[0];
        $currentTurn = $activeScenario['turns'][$this->stepIndex] ?? null;

        return view('livewire.ai-roleplay', [
            'scenarios' => $scenarios,
            'activeScenario' => $activeScenario,
            'currentHint' => $currentTurn['hint'] ?? null,
        ]);
    }

    private function loadScenario(int $index): void
    {
        $scenarios = $this->scenarios();
        $this->scenarioIndex = isset($scenarios[$index]) ? $index : 0;
        $this->stepIndex = 0;
        $this->userMessage = '';
        $this->showHint = false;
        $this->completed = false;
        $this->xpAwarded = 0;

        $firstTurn = $scenarios[$this->scenarioIndex]['turns'][0];
        $this->messages = [
            [
                'sender' => 'tutor',
                'text' => $firstTurn['prompt_ar'],
                'en_text' => $firstTurn['prompt_en'],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function scenarios(): array
    {
        return [
            [
                'title' => 'مناقشة المعمارية مع أستاذ المادة',
                'subtitle' => 'Two-tier vs Three-tier Architecture',
                'turns' => [
                    [
                        'prompt_ar' => 'تخيل أنك في اختبار شفهي: كيف تفرّق باختصار بين Two-tier و Three-tier architecture؟',
                        'prompt_en' => 'How do you differentiate Two-tier and Three-tier architecture?',
                        'keywords' => ['application', 'server', 'middle', 'three', 'طبقة', 'خادم', 'التطبيقات', 'وسيط'],
                        'hint' => 'اذكر وجود طبقة وسطى (Application Server) في المعمارية ثلاثية الطبقات.',
                        'feedback_good' => 'ممتاز! إجابتك دقيقة وتوضح دور طبقة Application Server الوسطى.',
                        'feedback_guide' => 'فكرة جيدة! تذكّر أن المعمارية ثلاثية الطبقات تضيف Application Server بين العميل وقاعدة البيانات.',
                        'feedback_en' => 'A three-tier architecture adds an application server layer between client and DBMS.',
                    ],
                    [
                        'prompt_ar' => 'سؤال المتابعة: ما المصطلح الإنجليزي الذي يصف حماية التطبيقات عند تغيير التخزين الفيزيائي؟',
                        'prompt_en' => 'Which concept shields applications from physical storage changes?',
                        'keywords' => ['independence', 'data independence', 'physical', 'استقلالية'],
                        'hint' => 'المصطلح يبدأ بـ Data... ويعني استقلالية البيانات.',
                        'feedback_good' => 'رائع! Data independence من أهم مفاهيم معمارية ANSI-SPARC في الامتحان.',
                        'feedback_guide' => 'المصطلح المطلوب هو Data independence (وبالأخص Physical data independence).',
                        'feedback_en' => 'Physical data independence protects higher schemas from storage changes.',
                    ],
                ],
            ],
            [
                'title' => 'مراجعة المعاملات والتزامن',
                'subtitle' => 'ACID & Concurrency Control',
                'turns' => [
                    [
                        'prompt_ar' => 'في سيناريو حجز التذاكر: ما الآلية التي تمنع تعارض مستخدمين يعدّلان نفس الصف في نفس اللحظة؟',
                        'prompt_en' => 'Which mechanism prevents conflicts when two users update the same row simultaneously?',
                        'keywords' => ['concurrency', 'locking', 'lock', 'تزامن', 'التزامن', 'أقفال'],
                        'hint' => 'المصطلح الإنجليزي هو Concurrency... ويعني التحكم في التزامن.',
                        'feedback_good' => 'أحسنت! Concurrency control يضمن سلامة التنفيذ المتزامن.',
                        'feedback_guide' => 'الإجابة الدقيقة هي Concurrency control (التحكم في التزامن).',
                        'feedback_en' => 'Concurrency control coordinates simultaneous transactions safely.',
                    ],
                    [
                        'prompt_ar' => 'وما اسم الخاصية في ACID التي تضمن تنفيذ المعاملة بالكامل أو إلغائها بالكامل (All or nothing)؟',
                        'prompt_en' => 'Which ACID property guarantees all-or-nothing execution?',
                        'keywords' => ['atomicity', 'الذرية', 'ذرية'],
                        'hint' => 'تبدأ بحرف A وتُترجم إلى الذرية.',
                        'feedback_good' => 'ممتاز! Atomicity تضمن وحدة المعاملة بالكامل.',
                        'feedback_guide' => 'الخاصية هي Atomicity (الذرية).',
                        'feedback_en' => 'Atomicity ensures a transaction executes completely or rolls back.',
                    ],
                ],
            ],
        ];
    }
}
