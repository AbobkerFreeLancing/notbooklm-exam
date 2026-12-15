<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => QuestionType::MultipleChoice,
            'lesson_key' => 'lesson-'.$this->faker->numberBetween(1, 5),
            'difficulty' => $this->faker->numberBetween(1, 3),
            'xp_value' => 10,
            'payload' => [
                'question_text' => $this->faker->sentence().'?',
                'options' => [
                    $this->faker->word(),
                    $this->faker->word(),
                    $this->faker->word(),
                    $this->faker->word(),
                ],
                'correct_index' => 0,
            ],
        ];
    }

    public function multipleChoice(?string $questionText = null, ?array $options = null, int $correctIndex = 0): static
    {
        $resolvedOptions = $options ?? ['Option A', 'Option B', 'Option C', 'Option D'];

        return $this->state(fn (): array => [
            'type' => QuestionType::MultipleChoice,
            'payload' => [
                'question_text' => $questionText ?? $this->faker->sentence().'?',
                'options' => $resolvedOptions,
                'correct_index' => $correctIndex,
            ],
        ]);
    }

    public function translation(
        string $sourceText = 'Peace be upon you',
        string $targetText = 'السلام عليكم',
        ?string $phoneticHints = 'as-salamu alaykum',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Translation,
            'payload' => [
                'source_text' => $sourceText,
                'target_text' => $targetText,
                'phonetic_hints' => $phoneticHints,
            ],
        ]);
    }

    public function fillInBlank(
        string $textWithPlaceholders = 'I ___ to the ___ every morning.',
        array $targetWords = ['go', 'school'],
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::FillInBlank,
            'payload' => [
                'text_with_placeholders' => $textWithPlaceholders,
                'target_words' => $targetWords,
            ],
        ]);
    }

    public function listening(
        ?string $audioUrl = null,
        string $transcriptionTarget = 'صباح الخير',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Listening,
            'payload' => [
                'audio_url' => $audioUrl ?? $this->faker->url().'/audio.mp3',
                'transcription_target' => $transcriptionTarget,
            ],
        ]);
    }
}
