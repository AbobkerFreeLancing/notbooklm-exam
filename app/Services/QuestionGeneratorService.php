<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Term;

class QuestionGeneratorService
{
    /**
     * Generate draft interactive questions (multiple_choice, translation, fill_blank)
     * from extracted lecture chunks and vocabulary terms, guaranteeing no duplicate questions.
     *
     * @param  array<int, array{index: int, title: string, content: string}>  $chunks
     * @param  array<int, array<string, mixed>>  $terms
     * @param  array<int, string>  $existingSignatures
     * @return array<int, array{
     *     english_term: string,
     *     type: string,
     *     prompt: string,
     *     options: array<int, string>,
     *     correct_answer: string,
     *     hint: string
     * }>
     */
    public function generateDraftQuestions(array $chunks, array $terms, array $existingSignatures = []): array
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
        $seenTerms = [];
        $seenSignatures = array_fill_keys($existingSignatures, true);
        $typesCycle = [
            QuestionType::MultipleChoice,
            QuestionType::Translation,
            QuestionType::FillBlank,
            QuestionType::Dictation,
            QuestionType::Speaking,
        ];

        foreach ($terms as $index => $term) {
            $english = trim((string) ($term['english_term'] ?? $term['term'] ?? ''));
            $arabic = trim((string) ($term['arabic_translation'] ?? $term['translation'] ?? ''));
            $termKey = mb_strtolower($english, 'UTF-8');

            if ($english === '' || $arabic === '' || isset($seenTerms[$termKey])) {
                continue;
            }
            $seenTerms[$termKey] = true;

            $explanation = trim((string) ($term['explanation'] ?? ''));
            if ($explanation === '') {
                $explanation = "يشير المصطلح {$english} في قواعد البيانات إلى: {$arabic}.";
            }

            // Generate 2 complementary question types per term (cycling across all skill types)
            $primaryType = $typesCycle[$index % count($typesCycle)];
            $secondaryType = $typesCycle[($index + 1) % count($typesCycle)];

            foreach ([$primaryType, $secondaryType] as $type) {
                $candidate = match ($type) {
                    QuestionType::MultipleChoice => $this->buildMultipleChoice($english, $arabic, $explanation, $arabicPool->all()),
                    QuestionType::Translation => $this->buildTranslation($english, $arabic, $explanation, $arabicPool->all()),
                    QuestionType::FillBlank => $this->buildFillBlank($english, (string) ($term['context_example'] ?? ''), $chunks, $explanation, $englishPool->all()),
                    QuestionType::Dictation => $this->buildDictation($english, (string) ($term['context_example'] ?? ''), $explanation, $englishPool->all()),
                    QuestionType::Speaking => $this->buildSpeaking($english, $explanation),
                    default => $this->buildMultipleChoice($english, $arabic, $explanation, $arabicPool->all()),
                };

                $signature = self::questionSignature($candidate['type'], $candidate['prompt']);
                if (isset($seenSignatures[$signature])) {
                    continue;
                }

                $seenSignatures[$signature] = true;
                $questions[] = $candidate;
            }
        }

        if (count($seenTerms) >= 2) {
            $matching = $this->buildWordMatching($terms);
            $matchingSig = self::questionSignature($matching['type'], $matching['prompt']);
            if ($matching['options'] !== [] && ! isset($seenSignatures[$matchingSig])) {
                $questions[] = $matching;
            }
        }

        return $questions;
    }

    public static function questionSignature(string $type, string $prompt): string
    {
        return mb_strtolower(trim($type).'|'.preg_replace('/\s+/u', ' ', trim($prompt)), 'UTF-8');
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

    /**
     * @param  array<int, array<string, mixed>>  $terms
     * @return array<string, mixed>
     */
    private function buildWordMatching(array $terms): array
    {
        $pairs = [];
        $optionRows = [];

        foreach ($terms as $term) {
            $english = trim((string) ($term['english_term'] ?? $term['term'] ?? ''));
            $arabic = trim((string) ($term['arabic_translation'] ?? $term['translation'] ?? ''));

            if ($english === '' || $arabic === '' || isset($pairs[$english])) {
                continue;
            }

            $pairs[$english] = $arabic;
            $optionRows[] = ['en' => $english, 'ar' => $arabic];

            if (count($pairs) >= 6) {
                break;
            }
        }

        return [
            'english_term' => '',
            'type' => QuestionType::WordMatching->value,
            'prompt' => 'طابق كل مصطلح إنجليزي من المحاضرة بالمعنى العربي الصحيح:',
            'options' => $optionRows,
            'correct_answer' => json_encode($pairs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'hint' => 'اربط كل مصطلح كما يرد في الامتحان بمعناه العربي الدقيق.',
        ];
    }

    /**
     * @param  array<int, string>  $englishPool
     * @return array<string, mixed>
     */
    private function buildDictation(string $english, string $contextExample, string $explanation, array $englishPool): array
    {
        $target = trim($contextExample) !== '' && str_word_count($contextExample) <= 10
            ? trim($contextExample, '. ')
            : $english;

        $words = preg_split('/\s+/u', $target) ?: [$english];
        $distractors = collect($englishPool)
            ->flatMap(fn (string $phrase): array => preg_split('/\s+/u', trim($phrase)) ?: [])
            ->reject(fn (string $w): bool => in_array($w, $words, true) || mb_strlen($w) < 2)
            ->unique()
            ->take(2)
            ->values()
            ->all();

        $options = collect([...$words, ...$distractors])->shuffle()->values()->all();

        return [
            'english_term' => $english,
            'type' => QuestionType::Dictation->value,
            'prompt' => 'استمع للجملة الإنجليزية واكتب ما تسمعه:',
            'options' => $options,
            'correct_answer' => $target,
            'hint' => $explanation,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSpeaking(string $english, string $explanation): array
    {
        return [
            'english_term' => $english,
            'type' => QuestionType::Speaking->value,
            'prompt' => 'انطق المصطلح الإنجليزي التالي بوضوح:',
            'options' => null,
            'correct_answer' => $english,
            'hint' => $explanation,
        ];
    }
}
