<?php

namespace Tests\Unit;

use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_choice_evaluates_text_and_option_index(): void
    {
        $question = Question::factory()->multipleChoice(
            prompt: 'What does "Concurrency Control" mean?',
            options: ['التحكم في التزامن', 'فهرسة البيانات', 'نسخ احتياطي'],
            correctAnswer: 'التحكم في التزامن',
        )->create();

        $this->assertTrue($question->checkAnswer('التحكم في التزامن'));
        $this->assertTrue($question->checkAnswer(0));
        $this->assertFalse($question->checkAnswer(1));
        $this->assertFalse($question->checkAnswer(false));
    }

    public function test_translation_eng_arabic_normalizes_diacritics_and_punctuation(): void
    {
        $question = Question::factory()->translation(
            prompt: 'Translate: Transaction Management',
            correctAnswer: 'إدارة المعاملات',
            hint: 'idarah al-muamalat',
        )->create();

        $this->assertTrue($question->checkAnswer('إدارة المعاملات'));
        $this->assertTrue($question->checkAnswer('  إِدَارَةُ المُعَامَلَاتِ!  '));
        $this->assertFalse($question->checkAnswer('بنية قواعد البيانات'));
    }

    public function test_fill_blank_supports_json_array_and_single_string_answers(): void
    {
        $multiBlank = Question::factory()->fillBlank(
            prompt: 'A ___ ensures ___ across database operations.',
            correctAnswer: ['transaction', 'atomicity'],
        )->create();

        $this->assertTrue($multiBlank->checkAnswer(['Transaction', 'atomicity']));
        $this->assertFalse($multiBlank->checkAnswer(['atomicity', 'transaction']));
        $this->assertFalse($multiBlank->checkAnswer(['transaction']));

        $singleBlank = Question::factory()->fillBlank(
            prompt: 'A primary ___ uniquely identifies each row.',
            correctAnswer: 'key',
            options: ['key', 'index', 'view'],
        )->create();

        $this->assertTrue($singleBlank->checkAnswer('KEY'));
    }

    public function test_listening_checks_transcription_target(): void
    {
        $question = Question::factory()->listening(
            audioUrl: 'https://example.com/audio/db-arch.mp3',
            correctAnswer: 'بنية قواعد البيانات',
        )->create();

        $this->assertTrue($question->checkAnswer('بِنْيَةُ قَوَاعِدِ البَيَانَاتِ.'));
        $this->assertFalse($question->checkAnswer('إدارة المعاملات'));
    }

    public function test_eloquent_relationships_connect_module_lesson_term_and_question(): void
    {
        $module = Module::factory()->create(['title' => 'Database Architecture']);
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $term = Term::factory()->create(['module_id' => $module->id]);
        $question = Question::factory()->create([
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
        ]);

        $this->assertTrue($module->lessons->contains($lesson));
        $this->assertTrue($module->terms->contains($term));
        $this->assertTrue($lesson->questions->contains($question));
        $this->assertTrue($term->questions->contains($question));
        $this->assertSame($lesson->id, $question->lesson->id);
        $this->assertSame($term->id, $question->term->id);
    }
}
