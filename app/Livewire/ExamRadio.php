<?php

namespace App\Livewire;

use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('راديو الامتحان والبودكاست — notbooklm-exam')]
class ExamRadio extends Component
{
    public int $episodeIndex = 0;

    public bool $hasListened = false;

    public bool $showTranscript = false;

    public string $selectedOption = '';

    public bool $answered = false;

    public bool $isCorrect = false;

    public int $xpAwarded = 0;

    public function selectEpisode(int $index): void
    {
        $episodes = $this->episodes();
        $this->episodeIndex = isset($episodes[$index]) ? $index : 0;
        $this->reset(['hasListened', 'showTranscript', 'selectedOption', 'answered', 'isCorrect', 'xpAwarded']);
    }

    public function markListened(): void
    {
        $this->hasListened = true;
    }

    public function toggleTranscript(): void
    {
        if (! $this->answered) {
            return;
        }

        $this->showTranscript = ! $this->showTranscript;
    }

    public function submitAnswer(string $option, GamificationService $gamificationService): void
    {
        if ($this->answered) {
            return;
        }

        $episodes = $this->episodes();
        $episode = $episodes[$this->episodeIndex] ?? $episodes[0];

        $this->hasListened = true;
        $this->selectedOption = $option;
        $this->answered = true;
        $this->isCorrect = $option === $episode['question']['correct'];
        $this->showTranscript = true;

        if ($user = Auth::user()) {
            $xp = $this->isCorrect ? 20 : 5;
            $gamificationService->awardXp($user, $xp);
            $gamificationService->updateStreak($user);
            $this->xpAwarded = $xp;
            $this->dispatch('stats-updated');
        }
    }

    public function render(): View
    {
        $episodes = $this->episodes();

        return view('livewire.exam-radio', [
            'episodes' => $episodes,
            'activeEpisode' => $episodes[$this->episodeIndex] ?? $episodes[0],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function episodes(): array
    {
        return [
            [
                'title' => 'حلقة 1: لماذا تعتمد تطبيقات الويب Three-Tier Architecture؟',
                'duration' => '45 ثانية',
                'script_en' => 'Welcome to Exam Radio. Modern web systems use a three-tier architecture. The presentation layer runs in the browser, the middle application server enforces security and business logic, and the database server stores data safely.',
                'question' => [
                    'prompt' => 'استناداً إلى الشرح الصوتي، ما الذي ينفذه خادم التطبيقات الأوسط (Application Server)؟',
                    'options' => [
                        'تطبيق قواعد الأمن ومنطق العمل (Security & Business Logic)',
                        'تشغيل متصفح الويب فقط',
                        'قراءة الأشرطة المغناطيسية',
                    ],
                    'correct' => 'تطبيق قواعد الأمن ومنطق العمل (Security & Business Logic)',
                ],
            ],
            [
                'title' => 'حلقة 2: من الوصول التسلسلي إلى النموذج العلائقي',
                'duration' => '40 ثانية',
                'script_en' => 'Early magnetic tape systems supported only sequential access, forcing programs to read records in order. In 1970, Edgar Codd proposed the relational model, organizing data into tables of rows and columns.',
                'question' => [
                    'prompt' => 'حسب الحلقة الصوتية، ما القيد الذي كان موجوداً في أنظمة الأشرطة المغناطيسية القديمة؟',
                    'options' => [
                        'كانت تدعم الوصول التسلسلي فقط (Sequential access)',
                        'كانت تعتمد على الجداول العلائقية',
                        'لم تكن تخزن أي سجلات',
                    ],
                    'correct' => 'كانت تدعم الوصول التسلسلي فقط (Sequential access)',
                ],
            ],
        ];
    }
}
