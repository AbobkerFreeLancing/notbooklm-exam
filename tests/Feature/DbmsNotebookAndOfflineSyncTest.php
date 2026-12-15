<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notebook;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\User;
use App\Models\UserLessonProgress;
use Database\Seeders\DbmsNotebookSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DbmsNotebookAndOfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_dbms_notebook_seeder_populates_eight_exact_sources_with_diverse_questions(): void
    {
        $this->seed(DbmsNotebookSeeder::class);

        $expectedSources = [
            'ch1_نسخة (1).pdf',
            'ch2_نسخة (1).pdf',
            'ch4_نسخة (1).pdf',
            'ch6 (1).pdf',
            'Lec07.pptx',
            'المحاضرة الثالثة.pdf',
            'المحاضرة الرابعة والخامسة.pdf',
            'المحاضرة الخامسة.pdf',
        ];

        $notebook = Notebook::query()->where('notebook_ref', 'notebooklm://dbms-complete-course')->firstOrFail();
        $modules = $notebook->modules()->get();

        $this->assertCount(8, $modules);
        $this->assertSame($expectedSources, $modules->pluck('source_name')->all());
        $this->assertSame('PPTX', $modules->firstWhere('source_name', 'Lec07.pptx')->source_type);

        // 8 sources x 6 diverse questions each = 48 questions covering all exercise types
        $this->assertSame(8, Lesson::query()->count());
        $this->assertSame(48, Question::query()->count());

        $types = Question::query()->pluck('type')->map(fn ($t) => $t->value)->unique()->values()->all();
        foreach (['multiple_choice', 'translation', 'fill_blank', 'word_matching', 'dictation', 'speaking'] as $expectedType) {
            $this->assertContains($expectedType, $types);
        }

        // Core DBMS topics covered
        $this->assertDatabaseHas('terms', ['english_term' => 'Single-row function']);
        $this->assertDatabaseHas('terms', ['english_term' => 'Relational algebra']);
        $this->assertDatabaseHas('terms', ['english_term' => 'Database view']);
        $this->assertDatabaseHas('terms', ['english_term' => 'Referential integrity']);

        // Idempotent re-seed does not duplicate sources or questions
        $this->seed(DbmsNotebookSeeder::class);
        $this->assertSame(8, Module::query()->where('notebook_id', $notebook->id)->count());
        $this->assertSame(48, Question::query()->count());
    }

    public function test_offline_bundle_endpoint_requires_auth_and_returns_complete_package(): void
    {
        $this->seed(DbmsNotebookSeeder::class);

        $this->getJson('/api/offline/bundle')->assertUnauthorized();

        $user = User::factory()->create(['total_xp' => 40, 'hearts' => 5]);
        $this->actingAs($user);

        $response = $this->getJson('/api/offline/bundle');
        $response->assertOk()
            ->assertJsonStructure([
                'version',
                'generated_at',
                'user' => ['id', 'name', 'total_xp', 'level', 'current_streak', 'hearts'],
                'notebooks',
                'modules',
                'lessons',
                'terms',
                'questions',
                'word_glossary_map',
            ]);

        $this->assertCount(8, $response->json('modules'));
        $this->assertCount(8, $response->json('lessons'));
        $this->assertCount(48, $response->json('questions'));
        $this->assertNotEmpty($response->json('word_glossary_map'));
    }

    public function test_offline_sync_endpoint_syncs_queued_progress_and_appends_fresh_questions_without_deleting(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->seed(DbmsNotebookSeeder::class);

        $user = User::factory()->create(['total_xp' => 0, 'hearts' => 5]);
        $firstModule = Module::query()->where('source_name', 'ch1_نسخة (1).pdf')->firstOrFail();
        $firstLesson = $firstModule->lessons()->with('questions')->firstOrFail();
        $firstQuestion = $firstLesson->questions->firstOrFail();

        $initialQuestionCount = $firstLesson->questions()->count();
        $this->assertSame(6, $initialQuestionCount);

        $this->actingAs($user);

        $response = $this->postJson('/api/offline/sync', [
            'answers' => [
                [
                    'question_id' => $firstQuestion->id,
                    'submitted_answer' => $firstQuestion->correct_answer,
                    'match_mistakes' => 0,
                ],
            ],
            'lesson_completions' => [
                [
                    'lesson_id' => $firstLesson->id,
                    'score_percentage' => 100,
                ],
            ],
            'refresh_questions' => true,
            'target_lesson_id' => $firstLesson->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('synced_answers_count', 1)
            ->assertJsonPath('synced_lessons_count', 1);

        $addedCount = (int) $response->json('added_questions_count');
        $this->assertGreaterThanOrEqual(1, $addedCount);

        // Existing questions are preserved while fresh ones are appended
        $this->assertSame($initialQuestionCount + $addedCount, $firstLesson->questions()->count());
        $this->assertDatabaseHas('questions', ['id' => $firstQuestion->id]);

        // Progress, XP, Streak, and SM-2 updated
        $this->assertSame($firstLesson->xp_reward, $user->fresh()->total_xp);
        $this->assertGreaterThanOrEqual(1, $user->fresh()->current_streak);
        $this->assertGreaterThanOrEqual(1, SpacedRepetition::query()->where('user_id', $user->id)->count());

        $progress = UserLessonProgress::query()
            ->where('user_id', $user->id)
            ->where('lesson_id', $firstLesson->id)
            ->firstOrFail();
        $this->assertSame(LessonStatus::Completed, $progress->status);
    }

    public function test_offline_refresh_questions_endpoint_appends_unique_questions(): void
    {
        config(['services.gemini.api_key' => null]);
        $this->seed(DbmsNotebookSeeder::class);

        $user = User::factory()->create();
        $module = Module::query()->where('source_name', 'ch4_نسخة (1).pdf')->firstOrFail();
        $lesson = $module->lessons()->firstOrFail();

        $this->actingAs($user);

        $response = $this->postJson('/api/offline/refresh-questions', [
            'lesson_id' => $lesson->id,
            'count' => 2,
        ]);

        $response->assertOk();
        $this->assertGreaterThanOrEqual(1, (int) $response->json('added_questions_count'));

        $hashes = $lesson->questions()->pluck('question_hash')->all();
        $this->assertSame(count($hashes), count(array_unique($hashes)));
    }

    public function test_learn_page_renders_offline_status_controls_and_script(): void
    {
        $this->seed(DbmsNotebookSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/learn')
            ->assertOk()
            ->assertSee('/js/offline-sync.js')
            ->assertSee('offline-sync-status')
            ->assertSee('بانتظار المزامنة')
            ->assertSee('مزامنة التقدم وتحديث الأسئلة')
            ->assertSee('ch1_نسخة (1).pdf')
            ->assertSee('المحاضرة الخامسة.pdf');
    }
}
