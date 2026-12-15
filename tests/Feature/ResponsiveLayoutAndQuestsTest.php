<?php

namespace Tests\Feature;

use App\Enums\LessonStatus;
use App\Livewire\LearningPath;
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
            ->assertSee('الدليل / المصطلحات')
            ->assertSee('تركيز الامتحان / دفتر المصادر')
            ->assertSee('تقدم الإتقان والمستوى')
            ->assertSee('المهام اليومية')
            ->assertSee('صندوق نقطة تفتيش الامتحان')
            ->assertSee('الاستيراد')
            ->assertSee('حسابي');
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
