<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Livewire\LessonPlayer;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class InstantBrowserQuizTest extends TestCase
{
    use RefreshDatabase;

    public function test_lesson_player_preloads_answers_explanations_and_glossary_map_for_browser_memory(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        $term = Term::factory()->for($module)->create([
            'english_term' => 'Concurrency control',
            'arabic_translation' => 'التحكم في التزامن',
            'explanation' => 'آلية تنسيق تنفيذ المعاملات المتزامنة.',
        ]);

        Question::factory()->for($lesson)->for($term)->create([
            'prompt' => 'Concurrency control coordinates database transactions.',
            'options' => ['التحكم في التزامن', 'تعريف المخطط'],
            'correct_answer' => 'التحكم في التزامن',
            'order_index' => 1,
        ]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson]);
        $questions = $player->get('questions');
        $glossaryMap = $player->get('wordGlossaryMap');

        $this->assertSame('التحكم في التزامن', $questions[0]['expected_answer']);
        $this->assertSame('آلية تنسيق تنفيذ المعاملات المتزامنة.', $questions[0]['explanation_ar']);
        $this->assertArrayHasKey('database', $glossaryMap);
        $this->assertNotEmpty($glossaryMap['database']['translation']);

        $this->get(route('lesson.play', $lesson))
            ->assertOk()
            ->assertSee('createLessonClientEngine');
    }

    public function test_renderless_client_sync_and_finalize_persist_progress_xp_and_sm2(): void
    {
        $user = User::factory()->create(['hearts' => 5, 'total_xp' => 0]);
        $module = Module::factory()->create();
        $lesson1 = Lesson::factory()->for($module)->create([
            'order_index' => 1,
            'xp_reward' => 30,
            'is_published' => true,
        ]);
        $lesson2 = Lesson::factory()->for($module)->create([
            'order_index' => 2,
            'is_published' => true,
        ]);

        $term1 = Term::factory()->for($module)->create(['english_term' => 'Primary key', 'arabic_translation' => 'المفتاح الأساسي']);
        $term2 = Term::factory()->for($module)->create(['english_term' => 'Foreign key', 'arabic_translation' => 'المفتاح الأجنبي']);

        $q1 = Question::factory()->for($lesson1)->for($term1)->create([
            'prompt' => 'Primary key',
            'options' => ['المفتاح الأساسي', 'الجمود المتبادل'],
            'correct_answer' => 'المفتاح الأساسي',
            'order_index' => 1,
        ]);

        $pairs = ['Primary key' => 'المفتاح الأساسي', 'Foreign key' => 'المفتاح الأجنبي'];
        $q2 = Question::factory()->for($lesson1)->for($term2)->wordMatching($pairs)->create(['order_index' => 2]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson1]);

        $player->call('syncClientAnswer', $q1->id, 'المفتاح الأساسي', 0, true)
            ->assertSet('correctCount', 1)
            ->assertSet('hintsRemaining', 2);

        $player->call('syncClientAnswer', $q2->id, $pairs, 1, false)
            ->assertSet('correctCount', 2);

        $player->call('finalizeClientSession', 2)
            ->assertSet('completed', true)
            ->assertSet('completionSummary.passed', true)
            ->assertSet('completionSummary.score_percentage', 100)
            ->assertDispatched('stats-updated');

        $this->assertSame(30, $user->fresh()->total_xp);
        $this->assertGreaterThanOrEqual(2, SpacedRepetition::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('user_question_histories', [
            'user_id' => $user->id,
            'question_id' => $q1->id,
        ]);

        $nextProgress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $lesson2->id)
            ->firstOrFail();
        $this->assertSame(LessonStatus::Unlocked, $nextProgress->status);
    }

    public function test_client_heart_loss_sync_triggers_out_of_hearts_screen_on_finalize(): void
    {
        $user = User::factory()->create(['hearts' => 1]);
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        Question::factory()->for($lesson)->wordMatching(['A' => 'أ', 'B' => 'ب'])->create(['order_index' => 1]);

        $this->actingAs($user);

        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('syncClientHeartLoss')
            ->assertSet('hearts', 0)
            ->call('finalizeClientSession', 3)
            ->assertSet('failedOutOfHearts', true)
            ->assertDispatched('stats-updated');

        $this->assertSame(0, $user->fresh()->hearts);
    }
}
