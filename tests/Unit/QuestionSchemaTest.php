<?php

namespace Tests\Unit;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_choice_answer_validation(): void
    {
        $question = Question::factory()->multipleChoice(
            questionText: 'What is "Book" in Arabic?',
            options: ['كتاب', 'قلم', 'باب', 'بيت'],
            correctIndex: 0,
        )->create();

        $this->assertTrue($question->checkAnswer(0));
        $this->assertTrue($question->checkAnswer('0'));
        $this->assertFalse($question->checkAnswer(1));
        $this->assertFalse($question->checkAnswer(false));
    }

    public function test_translation_eng_arabic_normalizes_diacritics_and_punctuation(): void
    {
        $question = Question::factory()->translation(
            sourceText: 'Good morning',
            targetText: 'صباح الخير',
            phoneticHints: 'sabah al-khayr',
        )->create();

        $this->assertTrue($question->checkAnswer('صباح الخير'));
        $this->assertTrue($question->checkAnswer('  صَبَاحُ الخَيْر!  '));
        $this->assertFalse($question->checkAnswer('مساء الخير'));
    }

    public function test_fill_in_blank_checks_ordered_target_words(): void
    {
        $question = Question::factory()->fillInBlank(
            textWithPlaceholders: 'She ___ Arabic every ___.',
            targetWords: ['studies', 'day'],
        )->create();

        $this->assertTrue($question->checkAnswer(['Studies', 'day']));
        $this->assertFalse($question->checkAnswer(['day', 'studies']));
        $this->assertFalse($question->checkAnswer(['studies']));
    }

    public function test_listening_checks_transcription_target(): void
    {
        $question = Question::factory()->listening(
            audioUrl: 'https://example.com/audio/greeting.mp3',
            transcriptionTarget: 'مرحبا كيف حالك',
        )->create();

        $this->assertTrue($question->checkAnswer('مَرْحَبًا، كَيْفَ حَالُك؟'));
        $this->assertFalse($question->checkAnswer('شكرا جزيلا'));
    }
}
