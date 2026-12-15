<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Livewire\LearningPath;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use App\Models\UserLessonProgress;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResponsiveLayoutAndQuestsTest extends TestCase
{
    use RefreshDatabase;

    public function test_learn_page_displays_datalingo_layout_sidebar_cards_and_mobile_nav(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($user);

        $response = $this->get('/learn');
        $response->assertOk()
            ->assertSee('DataLingo')
            ->assertSee('safe-area-inset-bottom')
            ->assertSee('pt-16 lg:pt-0 pb-24 lg:pb-8')
            ->assertSee('الدليل / المصطلحات')
            ->assertSee('تركيز الامتحان / دفتر المصادر')
            ->assertSee('تقدم الإتقان والمستوى')
            ->assertSee('المهام اليومية')
            ->assertSee('صندوق نقطة تفتيش الامتحان')
            ->assertSee('الاستيراد')
            ->assertSee('حسابي');

        // Lesson player uses distraction-free layout without the global 5-tab mobile bottom nav
        $lesson = Lesson::query()->where('is_published', true)->firstOrFail();
        $lessonResponse = $this->get(route('lesson.play', $lesson));
        $lessonResponse->assertOk()
            ->assertSee('pb-28 sm:pb-32')
            ->assertDontSee('grid grid-cols-5 items-center h-16');

        // SmartReview also keeps distraction-free bottom drawer without global mobile nav
        $this->get(route('review'))
            ->assertOk()
            ->assertDontSee('grid grid-cols-5 items-center h-16');
    }

    public function test_checkpoint_bonus_unlocks_on_lesson_completion_and_awards_xp_once(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $module = Module::query()->orderBy('order_index')->with('lessons')->firstOrFail();
        $firstLesson = $module->lessons->firstOrFail();

        $this->actingAs($user);

        // Locked before any lesson in the module is completed
        Livewire::test(LearningPath::class)
            ->call('claimCheckpointBonus', $module->id)
            ->assertSee('أكمل درساً واحداً على الأقل في هذه الوحدة');

        $this->assertSame(0, $user->fresh()->total_xp);

        // Mark first lesson completed -> unlocks module checkpoint bonus
        UserLessonProgress::query()->updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $firstLesson->id],
            [
                'status' => LessonStatus::Completed,
                'score_percentage' => 100,
                'attempts' => 1,
                'completed_at' => now(),
            ],
        );

        Livewire::test(LearningPath::class)
            ->call('claimCheckpointBonus', $module->id)
            ->assertDispatched('stats-updated')
            ->assertSee('تم الاستلام');

        $this->assertSame(15, $user->fresh()->total_xp);

        // Claiming twice does not duplicate XP
        Livewire::test(LearningPath::class)
            ->call('claimCheckpointBonus', $module->id)
            ->assertSee('تم استلام مكافأة نقطة التفتيش');

        $this->assertSame(15, $user->fresh()->total_xp);
    }
}
