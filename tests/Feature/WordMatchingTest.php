<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Livewire\LessonPlayer;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use App\Services\QuestionGeneratorService;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WordMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_model_validates_word_matching_pairs(): void
    {
        $question = Question::factory()->wordMatching([
            'Sequential access' => 'الوصول التسلسلي',
            'Direct access' => 'الوصول المباشر',
            'Relational model' => 'النموذج العلائقي',
            'Schema definition' => 'تعريف المخطط',
        ])->create();

        $this->assertTrue($question->checkAnswer([
            'Sequential access' => 'الوصول التسلسلي',
            'Direct access' => 'الوصول المباشر',
            'Relational model' => 'النموذج العلائقي',
            'Schema definition' => 'تعريف المخطط',
        ]));

        // Mismatched pair fails
        $this->assertFalse($question->checkAnswer([
            'Sequential access' => 'الوصول المباشر',
            'Direct access' => 'الوصول التسلسلي',
            'Relational model' => 'النموذج العلائقي',
            'Schema definition' => 'تعريف المخطط',
        ]));

        // Incomplete pairs fail
        $this->assertFalse($question->checkAnswer([
            'Sequential access' => 'الوصول التسلسلي',
        ]));
    }

    public function test_database_seeder_and_question_generator_include_word_matching(): void
    {
        $this->seed(DatabaseCourseSeeder::class);

        $matchingQuestions = Question::query()
            ->where('type', QuestionType::WordMatching)
            ->get();

        $this->assertCount(3, $matchingQuestions);

        $historyMatching = $matchingQuestions->last();
        $decoded = json_decode((string) $historyMatching->correct_answer, true);
        $this->assertArrayHasKey('Sequential access', $decoded);
        $this->assertArrayHasKey('Direct access', $decoded);
        $this->assertArrayHasKey('Relational model', $decoded);
        $this->assertArrayHasKey('Schema definition', $decoded);
        $this->assertArrayHasKey('Authorization', $decoded);
        $this->assertArrayHasKey('Two-tier architecture', $decoded);

        $generated = app(QuestionGeneratorService::class)->generateDraftQuestions([], [
            ['english_term' => 'Sequential access', 'arabic_translation' => 'الوصول التسلسلي'],
            ['english_term' => 'Direct access', 'arabic_translation' => 'الوصول المباشر'],
            ['english_term' => 'Relational model', 'arabic_translation' => 'النموذج العلائقي'],
            ['english_term' => 'Schema definition', 'arabic_translation' => 'تعريف المخطط'],
        ]);

        $this->assertTrue(collect($generated)->contains('type', QuestionType::WordMatching->value));
    }

    public function test_lesson_player_word_matching_handles_correct_wrong_and_completion_flow(): void
    {
        $user = User::factory()->create(['hearts' => 5, 'total_xp' => 0]);
        $module = Module::factory()->create(['order_index' => 1]);
        $lesson = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 1, 'xp_reward' => 25]);
        $term = Term::factory()->create(['module_id' => $module->id, 'english_term' => 'Sequential access']);

        $pairs = [
            'Sequential access' => 'الوصول التسلسلي',
            'Direct access' => 'الوصول المباشر',
            'Relational model' => 'النموذج العلائقي',
            'Schema definition' => 'تعريف المخطط',
        ];

        $question = Question::factory()->wordMatching($pairs)->create([
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
            'order_index' => 1,
        ]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSee('Exam Terms (EN)')
            ->assertSee('Sequential access')
            ->assertSee('الوصول التسلسلي');

        // 1. Wrong match: sets mismatch state, deducts 1 heart, does not lock cards
        $player->call('selectMatchLeft', 'Sequential access')
            ->call('selectMatchRight', 'الوصول المباشر')
            ->assertSet('matchWrongPair', ['left' => 'Sequential access', 'right' => 'الوصول المباشر'])
            ->assertSet('hearts', 4)
            ->assertSet('matchedPairs', [])
            ->assertDispatched('match-mismatch')
            ->assertDispatched('feedback-tone', isCorrect: false);

        $this->assertSame(4, $user->fresh()->hearts);

        // 2. Correct match: locks pair, pronounces English term, advances counter
        $player->call('selectMatchLeft', 'Sequential access')
            ->call('selectMatchRight', 'الوصول التسلسلي')
            ->assertSet('matchWrongPair', [])
            ->assertSet('matchedPairs', ['Sequential access' => 'الوصول التسلسلي'])
            ->assertSet('checked', false)
            ->assertDispatched('speak-term', text: 'Sequential access');

        // Attempting to re-select already matched term is ignored
        $player->call('selectMatchLeft', 'Sequential access')
            ->assertSet('selectedLeftKey', null);

        // 3. Complete remaining pairs -> marks question checked & correct, updates SM-2
        $player->call('selectMatchLeft', 'Direct access')
            ->call('selectMatchRight', 'الوصول المباشر')
            ->call('selectMatchLeft', 'Relational model')
            ->call('selectMatchRight', 'النموذج العلائقي')
            ->call('selectMatchLeft', 'Schema definition')
            ->call('selectMatchRight', 'تعريف المخطط')
            ->assertSet('checked', true)
            ->assertSet('isCorrect', true)
            ->assertSet('correctCount', 1)
            ->assertDispatched('stats-updated');

        $sr = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->where('term_id', $term->id)
            ->first();
        $this->assertNotNull($sr);

        // 4. Advance to completion summary & award lesson XP
        $player->call('nextQuestion')
            ->assertSet('completed', true)
            ->assertSet('completionSummary.passed', true)
            ->assertSet('completionSummary.xp_awarded', 25);

        $this->assertSame(25, $user->fresh()->total_xp);
    }
}
