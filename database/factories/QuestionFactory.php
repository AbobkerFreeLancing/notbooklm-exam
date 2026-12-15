<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Lesson;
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
            'lesson_id' => Lesson::factory(),
            'term_id' => null,
            'type' => QuestionType::MultipleChoice,
            'prompt' => 'What does "Concurrency Control" mean in Arabic?',
            'options' => ['التحكم في التزامن', 'فهرسة البيانات', 'نسخ احتياطي', 'تجزئة الجدول'],
            'correct_answer' => 'التحكم في التزامن',
            'hint' => 'Think about multiple transactions running simultaneously.',
            'audio_url' => null,
            'order_index' => 1,
        ];
    }

    public function multipleChoice(
        string $prompt = 'What does "Concurrency Control" mean?',
        ?array $options = null,
        string $correctAnswer = 'التحكم في التزامن',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::MultipleChoice,
            'prompt' => $prompt,
            'options' => $options ?? ['التحكم في التزامن', 'فهرسة البيانات', 'نسخ احتياطي', 'تجزئة الجدول'],
            'correct_answer' => $correctAnswer,
            'audio_url' => null,
        ]);
    }

    public function translation(
        string $prompt = 'Translate: Transaction Management',
        string $correctAnswer = 'إدارة المعاملات',
        ?string $hint = 'idarah al-muamalat',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Translation,
            'prompt' => $prompt,
            'options' => null,
            'correct_answer' => $correctAnswer,
            'hint' => $hint,
            'audio_url' => null,
        ]);
    }

    public function fillBlank(
        string $prompt = 'A ___ ensures ___ across database operations.',
        string|array $correctAnswer = ['transaction', 'atomicity'],
        ?array $options = ['transaction', 'atomicity', 'index', 'schema'],
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::FillBlank,
            'prompt' => $prompt,
            'options' => $options,
            'correct_answer' => is_array($correctAnswer) ? json_encode($correctAnswer, JSON_THROW_ON_ERROR) : $correctAnswer,
            'audio_url' => null,
        ]);
    }

    public function listening(
        ?string $audioUrl = null,
        string $correctAnswer = 'بنية قواعد البيانات',
        string $prompt = 'Listen and type what you hear.',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Listening,
            'prompt' => $prompt,
            'options' => null,
            'correct_answer' => $correctAnswer,
            'audio_url' => $audioUrl ?? $this->faker->url().'/audio.mp3',
        ]);
    }

    /**
     * @param  array<string, string>|null  $pairs
     */
    public function wordMatching(
        ?array $pairs = null,
        string $prompt = 'طابق كل مصطلح إنجليزي بالترجمة العربية الصحيحة:',
        ?string $hint = 'ركز على المصطلحات الأساسية كما ترد في أسئلة الامتحان.',
    ): static {
        $resolvedPairs = $pairs ?? [
            'Sequential access' => 'الوصول التسلسلي',
            'Direct access' => 'الوصول المباشر',
            'Relational model' => 'النموذج العلائقي',
            'Schema definition' => 'تعريف المخطط',
        ];

        $optionRows = [];
        foreach ($resolvedPairs as $en => $ar) {
            $optionRows[] = ['en' => $en, 'ar' => $ar];
        }

        return $this->state(fn (): array => [
            'type' => QuestionType::WordMatching,
            'prompt' => $prompt,
            'options' => $optionRows,
            'correct_answer' => json_encode($resolvedPairs, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'hint' => $hint,
            'audio_url' => null,
        ]);
    }

    public function dictation(
        string $correctAnswer = 'Concurrency control coordinates simultaneous transactions',
        ?array $options = null,
        string $prompt = 'استمع للجملة الإنجليزية واكتب ما تسمعه أو رتبه:',
        ?string $hint = 'استمع للسرعة البطيئة إذا لم تتضح الكلمات من المرة الأولى.',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Dictation,
            'prompt' => $prompt,
            'options' => $options,
            'correct_answer' => $correctAnswer,
            'hint' => $hint,
            'audio_url' => null,
        ]);
    }

    public function speaking(
        string $correctAnswer = 'Two-tier architecture connects client directly to server',
        string $prompt = 'انطق العبارة الإنجليزية التالية بوضوح:',
        ?string $hint = 'اضغط على زر الاستماع أولاً لمحاكاة النطق الصحيح.',
    ): static {
        return $this->state(fn (): array => [
            'type' => QuestionType::Speaking,
            'prompt' => $prompt,
            'options' => null,
            'correct_answer' => $correctAnswer,
            'hint' => $hint,
            'audio_url' => null,
        ]);
    }
}
