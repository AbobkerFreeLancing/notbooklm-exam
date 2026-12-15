<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Term;

class QuestionGeneratorService
{
    /**
     * Generate draft interactive questions (multiple_choice, translation, fill_blank)
     * from extracted lecture chunks and vocabulary terms.
     *
     * @param  array<int, array{index: int, title: string, content: string}>  $chunks
     * @param  array<int, array{english_term: string, arabic_translation: string, phonetic: string|null, context_example: string, explanation: string}>  $terms
     * @return array<int, array{
     *     english_term: string,
     *     type: string,
     *     prompt: string,
     *     options: array<int, string>,
     *     correct_answer: string,
     *     hint: string
     * }>
     */
    public function generateDraftQuestions(array $chunks, array $terms): array
    {
        if ($terms === []) {
            return [];
        }

        $existingTerms = Term::query()->limit(20)->get(['english_term', 'arabic_translation']);

        $arabicPool = collect($terms)
            ->pluck('arabic_translation')
            ->merge($existingTerms->pluck('arabic_translation'))
            ->merge([
                'التحكم في التزامن',
                'تعريف المخطط',
                'استقلالية البيانات',
                'مدير قاعدة البيانات',
                'النموذج العلائقي',
                'المفتاح الأساسي',
                'معالج الاستعلامات',
            ])
            ->filter(fn ($v): bool => is_string($v) && trim($v) !== '')
            ->unique()
            ->values();

        $englishPool = collect($terms)
            ->pluck('english_term')
            ->merge($existingTerms->pluck('english_term'))
            ->merge([
                'Concurrency control',
                'Schema definition',
                'Data independence',
                'Relational model',
                'Primary key',
                'Query processor',
                'Database instance',
            ])
            ->filter(fn ($v): bool => is_string($v) && trim($v) !== '')
            ->unique()
            ->values();

        $questions = [];
        $typesCycle = [
            QuestionType::MultipleChoice,
            QuestionType::Translation,
            QuestionType::FillBlank,
        ];

        foreach ($terms as $index => $term) {
            $english = trim((string) ($term['english_term'] ?? ''));
            $arabic = trim((string) ($term['arabic_translation'] ?? ''));

            if ($english === '' || $arabic === '') {
                continue;
            }

            $explanation = trim((string) ($term['explanation'] ?? ''));
            if ($explanation === '') {
                $explanation = "يشير المصطلح {$english} في قواعد البيانات إلى: {$arabic}.";
            }

            // Generate 2 complementary question types per term (cycling across all 3 types)
            $primaryType = $typesCycle[$index % 3];
            $secondaryType = $typesCycle[($index + 1) % 3];

            foreach ([$primaryType, $secondaryType] as $type) {
                $questions[] = match ($type) {
                    QuestionType::MultipleChoice => $this->buildMultipleChoice($english, $arabic, $explanation, $arabicPool->all()),
                    QuestionType::Translation => $this->buildTranslation($english, $arabic, $explanation, $arabicPool->all()),
                    QuestionType::FillBlank => $this->buildFillBlank($english, $term['context_example'] ?? '', $chunks, $explanation, $englishPool->all()),
                    default => $this->buildMultipleChoice($english, $arabic, $explanation, $arabicPool->all()),
                };
            }
        }

        return $questions;
    }

    /**
     * @param  array<int, string>  $arabicPool
     * @return array<string, mixed>
     */
    private function buildMultipleChoice(string $english, string $arabic, string $explanation, array $arabicPool): array
    {
        $distractors = collect($arabicPool)
            ->reject(fn (string $item): bool => $item === $arabic)
            ->take(3)
            ->values()
            ->all();

        $options = collect([$arabic, ...$distractors])->shuffle()->values()->all();

        return [
            'english_term' => $english,
            'type' => QuestionType::MultipleChoice->value,
            'prompt' => "ما الترجمة العربية الدقيقة للمصطلح \"{$english}\"؟",
            'options' => $options,
            'correct_answer' => $arabic,
            'hint' => $explanation,
        ];
    }

    /**
     * @param  array<int, string>  $arabicPool
     * @return array<string, mixed>
     */
    private function buildTranslation(string $english, string $arabic, string $explanation, array $arabicPool): array
    {
        $answerTokens = preg_split('/\s+/u', trim($arabic)) ?: [$arabic];

        $extraWords = collect($arabicPool)
            ->reject(fn (string $item): bool => $item === $arabic)
            ->flatMap(fn (string $phrase): array => preg_split('/\s+/u', trim($phrase)) ?: [])
            ->reject(fn (string $word): bool => in_array($word, $answerTokens, true) || mb_strlen($word) < 2)
            ->unique()
            ->take(3)
            ->values()
            ->all();

        $options = collect([...$answerTokens, ...$extraWords])->shuffle()->values()->all();

        return [
            'english_term' => $english,
            'type' => QuestionType::Translation->value,
            'prompt' => "رتّب الترجمة العربية لمصطلح: {$english}",
            'options' => $options,
            'correct_answer' => $arabic,
            'hint' => $explanation,
        ];
    }

    /**
     * @param  array<int, array{index: int, title: string, content: string}>  $chunks
     * @param  array<int, string>  $englishPool
     * @return array<string, mixed>
     */
    private function buildFillBlank(
        string $english,
        string $contextExample,
        array $chunks,
        string $explanation,
        array $englishPool,
    ): array {
        $sentence = $this->findSentenceWithTerm($english, $contextExample, $chunks);

        if ($sentence !== null) {
            $prompt = preg_replace('/'.preg_quote($english, '/').'/i', '___', $sentence, 1) ?? $sentence;
        } else {
            $prompt = 'In database management systems, ___ is a core concept covered in this lecture.';
        }

        $distractors = collect($englishPool)
            ->reject(fn (string $item): bool => mb_strtolower($item) === mb_strtolower($english))
            ->take(3)
            ->values()
            ->all();

        $options = collect([$english, ...$distractors])->shuffle()->values()->all();

        return [
            'english_term' => $english,
            'type' => QuestionType::FillBlank->value,
            'prompt' => $prompt,
            'options' => $options,
            'correct_answer' => $english,
            'hint' => $explanation,
        ];
    }

    /**
     * @param  array<int, array{index: int, title: string, content: string}>  $chunks
     */
    private function findSentenceWithTerm(string $english, string $contextExample, array $chunks): ?string
    {
        $candidates = [$contextExample];
        foreach ($chunks as $chunk) {
            $sentences = preg_split('/(?<=[.!?])\s+/u', (string) ($chunk['content'] ?? '')) ?: [];
            array_push($candidates, ...$sentences);
        }

        foreach ($candidates as $candidate) {
            $trimmed = trim((string) $candidate);
            if ($trimmed !== '' && stripos($trimmed, $english) !== false) {
                return $trimmed;
            }
        }

        return null;
    }
}
