<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Livewire\Glossary;
use App\Livewire\LearningPath;
use App\Livewire\LessonPlayer;
use App\Livewire\SmartReview;
use App\Livewire\TopStatsBar;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Services\GamificationService;
use App\Services\SpacedRepetitionService;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewirePlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_course_seeder_populates_curriculum_and_test_user(): void
    {
        $this->seed(DatabaseCourseSeeder::class);

        $this->assertSame(3, Module::query()->count());
        $this->assertSame(6, Lesson::query()->count());
        $this->assertSame(15, Term::query()->count());
        $this->assertSame(36, Question::query()->count());

        $testUser = User::query()->where('email', 'test@example.com')->first();
        $this->assertNotNull($testUser);

        $firstLesson = Module::query()->orderBy('order_index')->first()->lessons()->orderBy('order_index')->first();
        $this->assertDatabaseHas('user_lesson_progress', [
            'user_id' => $testUser->id,
            'lesson_id' => $firstLesson->id,
            'status' => LessonStatus::Unlocked->value,
        ]);
    }

    public function test_gamification_service_requires_seventy_percent_to_unlock_next_lesson(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create(['order_index' => 1]);
        $lesson1 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 1, 'xp_reward' => 20]);
        $lesson2 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 2, 'xp_reward' => 25]);

        $gamification = app(GamificationService::class);

        $failed = $gamification->recordLessonCompletion($user, $lesson1, 65);
        $this->assertFalse($failed['passed']);
        $this->assertSame(0, $failed['xp_awarded']);
        $this->assertNull(
            UserLessonProgress::query()->where('user_id', $user->id)->where('lesson_id', $lesson2->id)->first(),
        );

        $passed = $gamification->recordLessonCompletion($user, $lesson1, 70);
        $this->assertTrue($passed['passed']);
        $this->assertSame(20, $passed['xp_awarded']);
        $this->assertDatabaseHas('user_lesson_progress', [
            'user_id' => $user->id,
            'lesson_id' => $lesson2->id,
            'status' => LessonStatus::Unlocked->value,
        ]);
    }

    public function test_spaced_repetition_record_quality_maps_sm2_scores(): void
    {
        $user = User::factory()->create();
        $term = Term::factory()->create();
        $service = app(SpacedRepetitionService::class);

        $good = $service->recordQuality($user, $term, 4);
        $this->assertSame(1, $good->repetitions);
        $this->assertSame(1, $good->interval);

        $again = $service->recordQuality($user, $term, 1);
        $this->assertSame(0, $again->repetitions);
    }

    public function test_web_routes_enforce_auth_and_home_redirects(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/learn')->assertRedirect('/login');
        $this->get('/glossary')->assertRedirect('/login');
        $this->get('/review')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertRedirect('/learn');
    }

    public function test_learning_path_glossary_and_top_stats_bar_render_correctly(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($user);

        Livewire::test(TopStatsBar::class)
            ->assertSee('0 XP')
            ->assertSee('Lv.1')
            ->assertSee('5');

        Livewire::test(LearningPath::class)
            ->assertSee('بنية قواعد البيانات')
            ->assertSee('مستخدمو قواعد البيانات ومدير النظام')
            ->assertSee('ابدأ المراجعة')
            ->assertSee('ابدأ');

        Livewire::test(Glossary::class)
            ->assertSee('Concurrency control')
            ->set('search', 'Relational model')
            ->assertSee('النموذج العلائقي')
            ->assertDontSee('Two-tier architecture');
    }

    public function test_lesson_player_completes_lesson_and_dispatches_stats_updated(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $lesson = Module::query()->orderBy('order_index')->first()->lessons()->orderBy('order_index')->first();

        $this->actingAs($user);

        $component = Livewire::test(LessonPlayer::class, ['lesson' => $lesson]);

        foreach ($lesson->questions()->orderBy('order_index')->get() as $question) {
            if ($question->type->value === 'word_matching') {
                foreach (json_decode($question->correct_answer, true) as $en => $ar) {
                    $component->call('selectMatchLeft', $en)->call('selectMatchRight', $ar);
                }
            } elseif (in_array($question->type->value, ['translation', 'dictation'], true)) {
                $words = explode(' ', $question->correct_answer);
                foreach ($words as $word) {
                    $idx = array_search($word, $question->options, true);
                    $component->call('addWordFromBank', $idx);
                }
                $component->call('checkAnswer');
            } elseif ($question->type->value === 'speaking') {
                $component->call('recordSpokenTranscript', $question->correct_answer)
                    ->call('checkAnswer');
            } else {
                $component->call('selectOption', $question->correct_answer)
                    ->call('checkAnswer');
            }

            $component->assertSet('isCorrect', true)
                ->call('nextQuestion');
        }

        $component
            ->assertSet('completed', true)
            ->assertSet('completionSummary.passed', true)
            ->assertSet('completionSummary.score_percentage', 100)
            ->assertDispatched('stats-updated');

        $this->assertSame($lesson->xp_reward, $user->fresh()->total_xp);
    }

    public function test_smart_review_reuses_lesson_player_for_due_questions(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $dueQuestions = app(SpacedRepetitionService::class)->getDueQuestions($user, 10);
        $this->assertGreaterThan(0, $dueQuestions->count());

        $this->actingAs($user);

        $component = Livewire::test(SmartReview::class)
            ->assertSet('isReviewMode', true)
            ->assertSee('مراجعة ذكية');

        foreach ($dueQuestions as $question) {
            if ($question->type->value === 'word_matching') {
                foreach (json_decode($question->correct_answer, true) as $en => $ar) {
                    $component->call('selectMatchLeft', $en)->call('selectMatchRight', $ar);
                }
            } elseif (in_array($question->type->value, ['translation', 'dictation'], true)) {
                foreach (explode(' ', $question->correct_answer) as $word) {
                    $idx = array_search($word, $question->options, true);
                    $component->call('addWordFromBank', $idx);
                }
                $component->call('checkAnswer');
            } elseif ($question->type->value === 'speaking') {
                $component->call('recordSpokenTranscript', $question->correct_answer)
                    ->call('checkAnswer');
            } else {
                $component->call('selectOption', $question->correct_answer)
                    ->call('checkAnswer');
            }

            $component->assertSet('isCorrect', true)
                ->call('nextQuestion');
        }

        $component
            ->assertSet('completed', true)
            ->assertSet('completionSummary.score_percentage', 100)
            ->assertDispatched('stats-updated');

        $this->assertGreaterThan(0, $user->fresh()->total_xp);
    }

    public function test_lesson_player_deducts_heart_and_shows_explanation_on_wrong_answer(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $lesson = Module::query()->orderBy('order_index')->first()->lessons()->orderBy('order_index')->first();

        $this->actingAs($user);

        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('selectOption', 'إجابة خاطئة تماماً')
            ->call('checkAnswer')
            ->assertSet('isCorrect', false)
            ->assertSet('hearts', 4)
            ->assertDispatched('stats-updated');

        $this->assertSame(4, $user->fresh()->hearts);
    }
}
