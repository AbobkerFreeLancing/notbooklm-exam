<?php

namespace App\Livewire;

use App\Models\Question;
use App\Models\Term;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('المطابقة السريعة — notbooklm-exam')]
class MatchMadness extends Component
{
    public const int DURATION_SECONDS = 60;

    public int $timeLeft = self::DURATION_SECONDS;

    public int $score = 0;

    public int $combo = 0;

    public int $maxCombo = 0;

    public int $matchedTotal = 0;

    public int $xpAwarded = 0;

    public bool $gameOver = false;

    public ?string $selectedLeft = null;

    public ?string $selectedRight = null;

    /** @var array<string, string> */
    public array $boardPairs = [];

    /** @var array<int, string> */
    public array $leftItems = [];

    /** @var array<int, string> */
    public array $rightItems = [];

    /** @var array<string, string> */
    public array $matchedOnBoard = [];

    /** @var array{left?: string, right?: string} */
    public array $wrongFlash = [];

    public function mount(): void
    {
        $this->loadBoard();
    }

    public function restart(): void
    {
        $this->timeLeft = self::DURATION_SECONDS;
        $this->score = 0;
        $this->combo = 0;
        $this->maxCombo = 0;
        $this->matchedTotal = 0;
        $this->xpAwarded = 0;
        $this->gameOver = false;
        $this->selectedLeft = null;
        $this->selectedRight = null;
        $this->wrongFlash = [];
        $this->loadBoard();
    }

    public function selectLeft(string $english, SpacedRepetitionService $spacedRepetitionService): void
    {
        if ($this->gameOver || isset($this->matchedOnBoard[$english])) {
            return;
        }

        $this->wrongFlash = [];
        $this->selectedLeft = $this->selectedLeft === $english ? null : $english;

        if ($this->selectedLeft !== null && $this->selectedRight !== null) {
            $this->evaluatePair($spacedRepetitionService);
        }
    }

    public function selectRight(string $arabic, SpacedRepetitionService $spacedRepetitionService): void
    {
        if ($this->gameOver || in_array($arabic, $this->matchedOnBoard, true)) {
            return;
        }

        $this->wrongFlash = [];
        $this->selectedRight = $this->selectedRight === $arabic ? null : $arabic;

        if ($this->selectedLeft !== null && $this->selectedRight !== null) {
            $this->evaluatePair($spacedRepetitionService);
        }
    }

    public function finishGame(GamificationService $gamificationService, int $remainingSeconds = 0): void
    {
        if ($this->gameOver) {
            return;
        }

        $this->timeLeft = max(0, $remainingSeconds);
        $this->gameOver = true;

        $xp = $this->matchedTotal > 0
            ? min(60, max(10, $this->matchedTotal * 5 + $this->maxCombo * 2))
            : 0;

        $user = Auth::user();
        if ($user && $xp > 0) {
            $gamificationService->awardXp($user, $xp);
            $gamificationService->updateStreak($user);
            $this->xpAwarded = $xp;
            $this->dispatch('stats-updated');
        }
    }

    public function render(): View
    {
        return view('livewire.match-madness');
    }

    private function evaluatePair(SpacedRepetitionService $spacedRepetitionService): void
    {
        $left = (string) $this->selectedLeft;
        $right = (string) $this->selectedRight;

        $this->selectedLeft = null;
        $this->selectedRight = null;

        $isMatch = isset($this->boardPairs[$left])
            && Question::normalizeText($this->boardPairs[$left]) === Question::normalizeText($right);

        if (! $isMatch) {
            $this->combo = 0;
            $this->wrongFlash = ['left' => $left, 'right' => $right];
            $this->dispatch('feedback-tone', isCorrect: false);

            return;
        }

        $this->matchedOnBoard[$left] = $right;
        $this->matchedTotal++;
        $this->combo++;
        $this->maxCombo = max($this->maxCombo, $this->combo);
        $this->score += 10 + ($this->combo * 5);

        if ($user = Auth::user()) {
            $term = Term::query()->where('english_term', $left)->first();
            if ($term) {
                $spacedRepetitionService->recordReview($user, $term, 3);
            }
        }

        $this->dispatch('speak-term', text: $left);
        $this->dispatch('feedback-tone', isCorrect: true);

        if (count($this->matchedOnBoard) >= count($this->boardPairs)) {
            $this->loadBoard();
        }
    }

    private function loadBoard(): void
    {
        $terms = Term::query()->inRandomOrder()->limit(5)->get();

        if ($terms->isEmpty()) {
            $pairs = [
                'Sequential access' => 'الوصول التسلسلي',
                'Direct access' => 'الوصول المباشر',
                'Relational model' => 'النموذج العلائقي',
                'Schema definition' => 'تعريف المخطط',
                'Concurrency control' => 'التحكم في التزامن',
            ];
        } else {
            $pairs = [];
            foreach ($terms as $term) {
                $pairs[$term->english_term] = $term->arabic_translation;
            }
        }

        $this->boardPairs = $pairs;
        $this->leftItems = array_keys($pairs);
        $this->rightItems = array_values($pairs);
        shuffle($this->leftItems);
        shuffle($this->rightItems);
        $this->matchedOnBoard = [];
        $this->wrongFlash = [];
    }
}
