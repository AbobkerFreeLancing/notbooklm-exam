<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionAndReviewApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_modules_lessons_and_manage_all_four_question_types(): void
    {
        $module = Module::factory()->create([
            'title' => 'Database Architecture',
            'title_ar' => 'بنية قواعد البيانات',
            'order_index' => 1,
        ]);
        $lesson = Lesson::factory()->create([
            'module_id' => $module->id,
            'title' => 'Storage & Indexing',
            'title_ar' => 'التخزين والفهرسة',
            'order_index' => 1,
        ]);
        $term = Term::factory()->create([
            'module_id' => $module->id,
            'english_term' => 'Concurrency Control',
            'arabic_translation' => 'التحكم في التزامن',
        ]);

        $multipleChoice = $this->postJson('/api/questions', [
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
            'type' => 'multiple_choice',
            'prompt' => 'What does "Concurrency Control" mean?',
            'options' => ['التحكم في التزامن', 'فهرسة البيانات', 'نسخ احتياطي'],
            'correct_answer' => 'التحكم في التزامن',
            'hint' => 'Think about concurrent transactions.',
            'order_index' => 1,
        ]);
        $multipleChoice->assertCreated()->assertJsonPath('data.type', 'multiple_choice');

        $translation = $this->postJson('/api/questions', [
            'lesson_id' => $lesson->id,
            'type' => 'translation',
            'prompt' => 'Translate: Transaction Management',
            'correct_answer' => 'إدارة المعاملات',
            'hint' => 'idarah al-muamalat',
            'order_index' => 2,
        ]);
        $translation->assertCreated()->assertJsonPath('data.type', 'translation');

        $fillBlank = $this->postJson('/api/questions', [
            'lesson_id' => $lesson->id,
            'type' => 'fill_blank',
            'prompt' => 'A ___ ensures ___ across operations.',
            'options' => ['transaction', 'atomicity', 'index'],
            'correct_answer' => ['transaction', 'atomicity'],
            'order_index' => 3,
        ]);
        $fillBlank->assertCreated()->assertJsonPath('data.type', 'fill_blank');

        $listening = $this->postJson('/api/questions', [
            'lesson_id' => $lesson->id,
            'type' => 'listening',
            'prompt' => 'Listen and transcribe the Arabic phrase.',
            'correct_answer' => 'بنية قواعد البيانات',
            'audio_url' => 'https://cdn.example.com/audio/db.mp3',
            'order_index' => 4,
        ]);
        $listening->assertCreated()->assertJsonPath('data.type', 'listening');

        // Validation failure when listening question misses audio_url
        $this->postJson('/api/questions', [
            'lesson_id' => $lesson->id,
            'type' => 'listening',
            'prompt' => 'Missing audio URL',
            'correct_answer' => 'اختبار',
            'order_index' => 5,
        ])->assertUnprocessable()->assertJsonValidationErrors(['audio_url']);

        $this->getJson('/api/modules')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lessons.0.id', $lesson->id)
            ->assertJsonPath('data.0.terms.0.id', $term->id);

        $this->getJson("/api/lessons/{$lesson->id}")
            ->assertOk()
            ->assertJsonCount(4, 'data.questions');

        $this->getJson('/api/questions?type=translation')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $id = $multipleChoice->json('data.id');
        $this->patchJson("/api/questions/{$id}", ['hint' => 'Updated hint'])
            ->assertOk()
            ->assertJsonPath('data.hint', 'Updated hint');

        $this->deleteJson("/api/questions/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('questions', ['id' => $id]);
    }

    public function test_review_endpoints_schedule_terms_and_evaluate_optional_question_answer(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $term = Term::factory()->create([
            'module_id' => $module->id,
            'english_term' => 'Transaction Management',
            'arabic_translation' => 'إدارة المعاملات',
        ]);
        $question = Question::factory()->translation(
            prompt: 'Translate: Transaction Management',
            correctAnswer: 'إدارة المعاملات',
        )->create([
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
        ]);

        $this->actingAs($user)
            ->getJson('/api/reviews/due')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $term->id);

        $this->actingAs($user)
            ->postJson("/api/reviews/terms/{$term->id}", [
                'rating' => 'good',
                'question_id' => $question->id,
                'answer' => 'إِدَارَةُ المُعَامَلَاتِ!',
            ])
            ->assertOk()
            ->assertJsonPath('data.term_id', $term->id)
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.rating', 'good')
            ->assertJsonPath('data.repetitions', 1)
            ->assertJsonPath('data.interval', 1);

        $this->actingAs($user)
            ->getJson('/api/reviews/due')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
