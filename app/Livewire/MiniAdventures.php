<?php

namespace App\Livewire;

use App\Models\Term;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('مهام وبوابات الامتحان — notbooklm-exam')]
class MiniAdventures extends Component
{
    /** @var array<int, int> */
    public array $unlockedGates = [1];

    /** @var array<int, int> */
    public array $completedGates = [];

    public int $activeGate = 1;

    public string $selectedOption = '';

    public ?bool $lastGatePassed = null;

    public int $totalSessionXp = 0;

    public function openGate(int $gateId): void
    {
        if (! in_array($gateId, $this->unlockedGates, true)) {
            return;
        }

        $this->activeGate = $gateId;
        $this->selectedOption = '';
        $this->lastGatePassed = null;
    }

    public function submitGate(
        string $option,
        GamificationService $gamificationService,
        SpacedRepetitionService $spacedRepetitionService,
    ): void {
        $gates = $this->gates();
        $gate = $gates[$this->activeGate] ?? null;
        if (! $gate) {
            return;
        }

        $this->selectedOption = $option;
        $passed = $option === $gate['correct'];
        $this->lastGatePassed = $passed;

        if (! $passed) {
            $this->dispatch('feedback-tone', isCorrect: false);

            return;
        }

        $this->dispatch('feedback-tone', isCorrect: true);

        if (! in_array($this->activeGate, $this->completedGates, true)) {
            $this->completedGates[] = $this->activeGate;
            $nextGate = $this->activeGate + 1;
            if (isset($gates[$nextGate]) && ! in_array($nextGate, $this->unlockedGates, true)) {
                $this->unlockedGates[] = $nextGate;
            }

            if ($user = Auth::user()) {
                $gamificationService->awardXp($user, 20);
                $gamificationService->updateStreak($user);
                $this->totalSessionXp += 20;

                if ($term = Term::query()->where('english_term', $gate['term'])->first()) {
                    $spacedRepetitionService->recordReview($user, $term, 3);
                }

                $this->dispatch('stats-updated');
            }
        }
    }

    public function render(): View
    {
        $gates = $this->gates();

        return view('livewire.mini-adventures', [
            'gates' => $gates,
            'currentGate' => $gates[$this->activeGate] ?? $gates[1],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function gates(): array
    {
        return [
            1 => [
                'id' => 1,
                'title' => 'بوابة المعمارية (Architecture Gate)',
                'badge' => 'مهندس الطبقات',
                'term' => 'Two-tier architecture',
                'scenario_ar' => 'في سؤال امتحان: وردت عبارة خاطئة تقول إن "Two-tier architecture" تحتوي على خادم تطبيقات وسيط. ما التصحيح الصحيح؟',
                'scenario_en' => 'Buggy Exam Claim: "Two-tier architecture places an Application Server between client and DBMS."',
                'options' => [
                    'العبارة تصف Three-tier architecture وليس Two-tier',
                    'العبارة صحيحة لأن Two-tier تعني ثلاث طبقات',
                    'العبارة تصف Sequential access على الأشرطة',
                ],
                'correct' => 'العبارة تصف Three-tier architecture وليس Two-tier',
                'explanation' => 'في Two-tier يتصل العميل مباشرة بخادم قاعدة البيانات، بينما وجود خادم تطبيقات وسيط يميز Three-tier.',
            ],
            2 => [
                'id' => 2,
                'title' => 'بوابة المخطط والحالة (Schema vs Instance Gate)',
                'badge' => 'حارس البيانات',
                'term' => 'Database instance',
                'scenario_ar' => 'أراد طالب اختيار المصطلح الذي يتغير باستمرار مع كل عملية INSERT و DELETE. أي مصطلح يجب أن يختار؟',
                'scenario_en' => 'Which term changes frequently with every INSERT, UPDATE, or DELETE?',
                'options' => [
                    'Database instance (حالة قاعدة البيانات)',
                    'Schema definition (تعريف المخطط)',
                    'Relational model (النموذج العلائقي)',
                ],
                'correct' => 'Database instance (حالة قاعدة البيانات)',
                'explanation' => 'المخطط (Schema) ثابت نسبياً بينما الحالة (Database instance) تتغير مع كل تعديل على البيانات.',
            ],
            3 => [
                'id' => 3,
                'title' => 'بوابة إصلاح أخطاء الامتحان (ACID Gate)',
                'badge' => 'خبير المعاملات',
                'term' => 'Concurrency control',
                'scenario_ar' => 'تحويل بنكي تعثّر في منتصفه بعد خصم المبلغ وقبل إضافته للحساب الآخر. أي مبدأ يمنع بقاء هذا الخطأ؟',
                'scenario_en' => 'A bank transfer crashes halfway after debiting Account A before crediting Account B.',
                'options' => [
                    'Atomicity — الذرية (إلغاء المعاملة بالكامل Rollback)',
                    'Sequential access — الوصول المتسلسل',
                    'Two-tier architecture — معمارية الطبقتين',
                ],
                'correct' => 'Atomicity — الذرية (إلغاء المعاملة بالكامل Rollback)',
                'explanation' => 'الذرية (Atomicity) تضمن مبدأ الكل أو لا شيء وتلغي التغييرات الجزئية عند الفشل.',
            ],
        ];
    }
}
