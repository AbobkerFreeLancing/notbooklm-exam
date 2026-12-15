<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionAndReviewApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_validate_all_four_question_types(): void
    {
        $multipleChoice = $this->postJson('/api/questions', [
            'type' => 'multiple_choice',
            'lesson_key' => 'basics-1',
            'xp_value' => 10,
            'payload' => [
                'question_text' => 'What does "شكرًا" mean?',
                'options' => ['Hello', 'Thank you', 'Goodbye'],
                'correct_index' => 1,
            ],
        ]);
        $multipleChoice->assertCreated()->assertJsonPath('data.type', 'multiple_choice');

        $translation = $this->postJson('/api/questions', [
            'type' => 'translation',
            'lesson_key' => 'basics-1',
            'payload' => [
                'source_text' => 'Good evening',
                'target_text' => 'مساء الخير',
                'phonetic_hints' => 'masa al-khayr',
            ],
        ]);
        $translation->assertCreated()->assertJsonPath('data.payload.phonetic_hints', 'masa al-khayr');

        $fillInBlank = $this->postJson('/api/questions', [
            'type' => 'fill_in_blank',
            'lesson_key' => 'basics-2',
            'payload' => [
                'text_with_placeholders' => 'I ___ water and ___ bread.',
                'target_words' => ['drink', 'eat'],
            ],
        ]);
        $fillInBlank->assertCreated()->assertJsonPath('data.payload.target_words.0', 'drink');

        $listening = $this->postJson('/api/questions', [
            'type' => 'listening',
            'lesson_key' => 'basics-2',
            'payload' => [
                'audio_url' => 'https://cdn.example.com/audio/lesson1.mp3',
                'transcription_target' => 'أهلا وسهلا',
            ],
        ]);
        $listening->assertCreated()->assertJsonPath('data.type', 'listening');

        // Invalid correct_index out of bounds
        $this->postJson('/api/questions', [
            'type' => 'multiple_choice',
            'payload' => [
                'question_text' => 'Invalid?',
                'options' => ['A', 'B'],
                'correct_index' => 5,
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['payload.correct_index']);

        // Filter by type
        $this->getJson('/api/questions?type=translation')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Partial update & delete
        $id = $multipleChoice->json('data.id');
        $this->patchJson("/api/questions/{$id}", ['difficulty' => 3])
            ->assertOk()
            ->assertJsonPath('data.difficulty', 3);

        $this->deleteJson("/api/questions/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('questions', ['id' => $id]);
    }

    public function test_review_endpoints_evaluate_answers_and_schedule_next_review(): void
    {
        $user = User::factory()->create();
        $question = Question::factory()->translation(
            sourceText: 'Thank you',
            targetText: 'شكرا',
            phoneticHints: 'shukran',
        )->create();

        $this->actingAs($user)
            ->getJson('/api/reviews/due')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $question->id);

        $this->actingAs($user)
            ->postJson("/api/reviews/{$question->id}", [
                'rating' => 'good',
                'answer' => 'شُكْرًا!',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.rating', 'good')
            ->assertJsonPath('data.repetitions', 1)
            ->assertJsonPath('data.interval', 1);

        // No longer due immediately after 'good' review
        $this->actingAs($user)
            ->getJson('/api/reviews/due')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
