<?php

namespace App\Models;

use App\Enums\QuestionType;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'lesson_key',
        'difficulty',
        'xp_value',
        'payload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'difficulty' => 'integer',
            'xp_value' => 'integer',
            'payload' => 'array',
        ];
    }

    /**
     * @return HasMany<SpacedRepetition, $this>
     */
    public function spacedRepetitions(): HasMany
    {
        return $this->hasMany(SpacedRepetition::class);
    }

    /**
     * Evaluate a user's submitted answer against this question's schema.
     */
    public function checkAnswer(mixed $submittedAnswer): bool
    {
        $payload = $this->payload ?? [];

        return match ($this->type) {
            QuestionType::MultipleChoice => $this->checkMultipleChoice($submittedAnswer, $payload),
            QuestionType::Translation => $this->checkNormalizedString($submittedAnswer, (string) ($payload['target_text'] ?? '')),
            QuestionType::FillInBlank => $this->checkFillInBlank($submittedAnswer, (array) ($payload['target_words'] ?? [])),
            QuestionType::Listening => $this->checkNormalizedString($submittedAnswer, (string) ($payload['transcription_target'] ?? '')),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function checkMultipleChoice(mixed $submittedAnswer, array $payload): bool
    {
        if (is_bool($submittedAnswer)) {
            return false;
        }

        $selectedIndex = filter_var($submittedAnswer, FILTER_VALIDATE_INT);
        $correctIndex = $payload['correct_index'] ?? null;

        return $selectedIndex !== false
            && is_int($correctIndex)
            && $selectedIndex === $correctIndex;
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
     * @param  array<int, string>  $targetWords
     */
    private function checkFillInBlank(mixed $submittedAnswer, array $targetWords): bool
    {
        if (! is_array($submittedAnswer) || count($submittedAnswer) !== count($targetWords) || $targetWords === []) {
            return false;
        }

        $submittedList = array_values($submittedAnswer);
        foreach (array_values($targetWords) as $index => $expectedWord) {
            if (! $this->checkNormalizedString($submittedList[$index] ?? null, (string) $expectedWord)) {
                return false;
            }
        }

        return true;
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
