<?php

namespace App\Models;

use App\Enums\QuestionType;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    protected $fillable = [
        'lesson_id',
        'term_id',
        'type',
        'prompt',
        'options',
        'correct_answer',
        'hint',
        'audio_url',
        'image_url',
        'order_index',
        'question_hash',
    ];

    protected static function booted(): void
    {
        static::saving(function (Question $question): void {
            if (! $question->question_hash && $question->prompt) {
                $typeValue = $question->type instanceof QuestionType
                    ? $question->type->value
                    : (string) $question->type;
                $question->question_hash = self::computeHash($typeValue, (string) $question->prompt);
            }
        });
    }

    public static function computeHash(string $type, string $prompt): string
    {
        $normalizedPrompt = preg_replace('/\s+/u', ' ', mb_strtolower(trim($prompt), 'UTF-8')) ?? '';

        return hash('sha256', mb_strtolower(trim($type), 'UTF-8').'|'.$normalizedPrompt);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'order_index' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<Term, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(Term::class);
    }

    /**
     * Evaluate a submitted answer against this question's type and correct_answer.
     */
    public function checkAnswer(mixed $submittedAnswer): bool
    {
        return match ($this->type) {
            QuestionType::MultipleChoice => $this->checkMultipleChoice($submittedAnswer),
            QuestionType::Translation, QuestionType::Listening, QuestionType::Dictation => $this->checkNormalizedString(
                $submittedAnswer,
                (string) $this->correct_answer,
            ),
            QuestionType::FillBlank => $this->checkFillBlank($submittedAnswer),
            QuestionType::WordMatching => $this->checkWordMatching($submittedAnswer),
            QuestionType::Speaking => $this->checkSpeaking($submittedAnswer),
        };
    }

    /**
     * Compute speech similarity score (0-100) for speaking exercises.
     */
    public function speechSimilarity(mixed $submittedAnswer): int
    {
        if (! is_string($submittedAnswer) || trim($submittedAnswer) === '') {
            return 0;
        }

        $actual = self::normalizeText($submittedAnswer);
        $expected = self::normalizeText((string) $this->correct_answer);

        if ($actual === '' || $expected === '') {
            return 0;
        }

        similar_text($actual, $expected, $percent);

        return (int) round($percent);
    }

    private function checkMultipleChoice(mixed $submittedAnswer): bool
    {
        if (is_bool($submittedAnswer)) {
            return false;
        }

        if (is_string($submittedAnswer) && $this->checkNormalizedString($submittedAnswer, (string) $this->correct_answer)) {
            return true;
        }

        $selectedIndex = filter_var($submittedAnswer, FILTER_VALIDATE_INT);
        $options = $this->options ?? [];

        if ($selectedIndex !== false && isset($options[$selectedIndex])) {
            return $this->checkNormalizedString((string) $options[$selectedIndex], (string) $this->correct_answer);
        }

        return false;
    }

    private function checkFillBlank(mixed $submittedAnswer): bool
    {
        $decodedExpected = json_decode((string) $this->correct_answer, true);

        if (is_array($decodedExpected)) {
            if (! is_array($submittedAnswer) || count($submittedAnswer) !== count($decodedExpected) || $decodedExpected === []) {
                return false;
            }

            $submittedList = array_values($submittedAnswer);
            foreach (array_values($decodedExpected) as $index => $expectedWord) {
                if (! $this->checkNormalizedString($submittedList[$index] ?? null, (string) $expectedWord)) {
                    return false;
                }
            }

            return true;
        }

        return $this->checkNormalizedString($submittedAnswer, (string) $this->correct_answer);
    }

    private function checkWordMatching(mixed $submittedAnswer): bool
    {
        $expectedPairs = json_decode((string) $this->correct_answer, true);

        if (! is_array($expectedPairs) || $expectedPairs === [] || ! is_array($submittedAnswer)) {
            return false;
        }

        if (count($submittedAnswer) !== count($expectedPairs)) {
            return false;
        }

        foreach ($expectedPairs as $left => $right) {
            $submittedRight = $submittedAnswer[$left] ?? null;
            if (! $this->checkNormalizedString($submittedRight, (string) $right)) {
                return false;
            }
        }

        return true;
    }

    private function checkSpeaking(mixed $submittedAnswer): bool
    {
        return $this->speechSimilarity($submittedAnswer) >= 75;
    }

    private function checkNormalizedString(mixed $submittedAnswer, string $expected): bool
    {
        if (! is_string($submittedAnswer) || $expected === '') {
            return false;
        }

        $normalizedSubmitted = self::normalizeText($submittedAnswer);
        $normalizedExpected = self::normalizeText($expected);

        return $normalizedSubmitted !== '' && $normalizedSubmitted === $normalizedExpected;
    }

    /**
     * Normalize English/Arabic text by stripping Arabic diacritics, punctuation, case, and extra spaces.
     */
    public static function normalizeText(string $text): string
    {
        $cleaned = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;
        $cleaned = preg_replace('/\p{P}+/u', ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s+/u', ' ', trim($cleaned)) ?? trim($cleaned);

        return mb_strtolower($cleaned, 'UTF-8');
    }
}
