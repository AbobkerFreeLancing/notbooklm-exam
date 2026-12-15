<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Livewire\Glossary;
use App\Livewire\LessonPlayer;
use App\Livewire\Profile;
use App\Models\DailyLog;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Services\GamificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_requires_auth_and_displays_mastered_terms_accuracy_and_streaks(): void
    {
        $this->get('/profile')->assertRedirect('/login');

        $user = User::factory()->create([
            'total_xp' => 140,
            'level' => 2,
            'current_streak' => 3,
            'longest_streak' => 7,
            'streak_freezes' => 1,
        ]);

        $module = Module::factory()->create();
        $lesson1 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 1]);
        $lesson2 = Lesson::factory()->create(['module_id' => $module->id, 'order_index' => 2]);

        UserLessonProgress::query()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id,
            'status' => LessonStatus::Completed,
            'score_percentage' => 80,
            'attempts' => 1,
        ]);
        UserLessonProgress::query()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson2->id,
            'status' => LessonStatus::Completed,
            'score_percentage' => 100,
            'attempts' => 2,
        ]);

        // 2 mastered terms (interval > 7), 1 non-mastered (interval = 6)
        $t1 = Term::factory()->create(['module_id' => $module->id, 'english_term' => 'ACID']);
        $t2 = Term::factory()->create(['module_id' => $module->id, 'english_term' => 'Indexing']);
        $t3 = Term::factory()->create(['module_id' => $module->id, 'english_term' => 'Sharding']);

        SpacedRepetition::query()->create([
            'user_id' => $user->id,
            'term_id' => $t1->id,
            'repetitions' => 3,
            'interval' => 12,
            'ease_factor' => 2.50,
            'next_review_at' => now()->addDays(12),
        ]);
        SpacedRepetition::query()->create([
            'user_id' => $user->id,
            'term_id' => $t2->id,
            'repetitions' => 3,
            'interval' => 8,
            'ease_factor' => 2.60,
            'next_review_at' => now()->addDays(8),
        ]);
        SpacedRepetition::query()->create([
            'user_id' => $user->id,
            'term_id' => $t3->id,
            'repetitions' => 2,
            'interval' => 6,
            'ease_factor' => 2.50,
            'next_review_at' => now()->addDays(6),
        ]);

        DailyLog::query()->create([
            'user_id' => $user->id,
            'activity_date' => now()->toDateString(),
            'xp_earned' => 50,
            'lessons_completed' => 2,
            'goal_met' => true,
        ]);

        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->assertViewHas('masteredTermsCount', 2)
            ->assertViewHas('completedLessonsCount', 2)
            ->assertViewHas('overallAccuracy', 90)
            ->assertSee('140')
            ->assertSee('90%');

        $this->get('/profile')
            ->assertOk()
            ->assertSee('/manifest.json')
            ->assertSee('/sw.js');
    }

    public function test_streak_freeze_purchase_deducts_xp_and_validates_balance(): void
    {
        $gamification = app(GamificationService::class);
        $lowXpUser = User::factory()->create(['total_xp' => 30, 'streak_freezes' => 0]);

        $this->expectException(InvalidArgumentException::class);
        $gamification->purchaseStreakFreeze($lowXpUser);
    }

    public function test_profile_component_buys_streak_freeze_for_xp_and_updates_daily_goal(): void
    {
        $user = User::factory()->create([
            'total_xp' => 120,
            'level' => 2,
            'streak_freezes' => 0,
            'daily_goal_xp' => 50,
        ]);

        $this->actingAs($user);

        Livewire::test(Profile::class)
            ->call('buyStreakFreeze')
            ->assertDispatched('stats-updated')
            ->assertSet('errorMessage', null);

        $fresh = $user->fresh();
        $this->assertSame(70, $fresh->total_xp);
        $this->assertSame(1, $fresh->level);
        $this->assertSame(1, $fresh->streak_freezes);

        // Second purchase leaves 20 XP, third fails gracefully
        Livewire::test(Profile::class)
            ->call('buyStreakFreeze')
            ->call('buyStreakFreeze')
            ->assertNotSet('errorMessage', null);

        $this->assertSame(20, $user->fresh()->total_xp);
        $this->assertSame(2, $user->fresh()->streak_freezes);

        Livewire::test(Profile::class)
            ->set('dailyGoalInput', 80)
            ->call('updateDailyGoal')
            ->assertHasNoErrors()
            ->assertDispatched('stats-updated');

        $this->assertSame(80, $user->fresh()->daily_goal_xp);
    }

    public function test_glossary_and_lesson_player_render_normal_and_slow_speech_with_audio_url(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $term = Term::factory()->create([
            'module_id' => $module->id,
            'english_term' => 'Concurrency Control',
            'audio_url' => 'https://cdn.example.com/audio/concurrency.mp3',
        ]);
        Question::factory()->translation()->create([
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
        ]);

        $this->actingAs($user);

        Livewire::test(Glossary::class)
            ->assertSee('speakEnglish')
            ->assertSee('0.95')
            ->assertSee('0.6')
            ->assertSee('https:\/\/cdn.example.com\/audio\/concurrency.mp3', escape: false);

        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSee('speakEnglish')
            ->assertSee('0.6')
            ->assertSee('https:\/\/cdn.example.com\/audio\/concurrency.mp3', escape: false);
    }

    public function test_pwa_manifest_service_worker_and_deployment_guide_exist(): void
    {
        $this->assertFileExists(public_path('manifest.json'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon.svg'));
        $this->assertFileExists(base_path('DEPLOYMENT.md'));

        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/learn', $manifest['start_url']);
        $this->assertSame('rtl', $manifest['dir']);

        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('/glossary', $sw);
        $this->assertStringContainsString('/build/manifest.json', $sw);
    }
}
