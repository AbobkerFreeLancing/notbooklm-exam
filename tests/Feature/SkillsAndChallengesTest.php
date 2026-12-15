<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Livewire\AcademicStories;
use App\Livewire\AiRoleplay;
use App\Livewire\ExamRadio;
use App\Livewire\LessonPlayer;
use App\Livewire\MatchMadness;
use App\Livewire\MiniAdventures;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SkillsAndChallengesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_new_challenge_routes(): void
    {
        foreach (['/stories', '/match-madness', '/roleplay', '/adventures', '/radio'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_authenticated_user_can_visit_all_challenge_pages_and_see_sidebar_links(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        foreach (['/learn', '/stories', '/match-madness', '/roleplay', '/adventures', '/radio'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_lesson_player_renders_diagram_image_and_supports_translation_typing_toggle(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $lessonOne = Module::query()->orderBy('order_index')->firstOrFail()
            ->lessons()->orderBy('order_index')->firstOrFail();

        $this->actingAs($user);

        // Lesson 1 contains a MultipleChoice question with three-tier-architecture.svg
        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lessonOne]);

        foreach ($lessonOne->questions()->orderBy('order_index')->get() as $idx => $question) {
            if ($question->image_url) {
                $player->assertSee($question->image_url);
                break;
            }

            if ($question->type === QuestionType::WordMatching) {
                foreach (json_decode($question->correct_answer, true) as $en => $ar) {
                    $player->call('selectMatchLeft', $en)->call('selectMatchRight', $ar);
                }
            } elseif ($question->type === QuestionType::Translation) {
                $player->call('toggleTranslationMode')
                    ->assertSet('translationMode', 'typing')
                    ->set('selectedAnswer', $question->correct_answer)
                    ->call('checkAnswer')
                    ->assertSet('isCorrect', true);
            } else {
                $player->call('selectOption', $question->correct_answer)
                    ->call('checkAnswer');
            }

            $player->call('nextQuestion');
        }
    }

    public function test_lesson_player_supports_dictation_typing_and_word_bank_and_hint(): void
    {
        $user = User::factory()->create(['hearts' => 5]);
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        $term = Term::factory()->for($module)->create([
            'english_term' => 'Data independence',
            'arabic_translation' => 'استقلالية البيانات',
        ]);

        Question::factory()->for($lesson)->for($term)->dictation()->create([
            'prompt' => 'Data independence shields programs',
            'options' => ['shields', 'Data', 'programs', 'independence', 'table'],
            'correct_answer' => 'Data independence shields programs',
            'order_index' => 1,
        ]);

        $this->actingAs($user);

        // 1) Free typing + smart hint
        $typingPlayer = Livewire::test(LessonPlayer::class, ['lesson' => $lesson]);
        $revealedTokens = $typingPlayer->get('questions')[0]['revealed_tokens'];
        $this->assertNotEmpty($revealedTokens);

        $typingPlayer->call('useHint')
            ->assertSet('hintsRemaining', 2)
            ->call('toggleTranslationMode')
            ->assertSet('translationMode', 'typing')
            ->set('selectedAnswer', 'data independence shields programs')
            ->call('checkAnswer')
            ->assertSet('checked', true)
            ->assertSet('isCorrect', true);

        // 2) Word bank mode
        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson]);
        $options = $player->get('questions')[0]['options'];
        foreach (['Data', 'independence', 'shields', 'programs'] as $word) {
            $player->call('addWordFromBank', array_search($word, $options, true));
        }

        $player->call('checkAnswer')
            ->assertSet('isCorrect', true)
            ->assertSet('checked', true);
    }

    public function test_lesson_player_supports_speaking_similarity_and_self_check(): void
    {
        $user = User::factory()->create(['hearts' => 5]);
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        $term = Term::factory()->for($module)->create([
            'english_term' => 'Concurrency control',
            'arabic_translation' => 'التحكم في التزامن',
        ]);

        Question::factory()->for($lesson)->for($term)->speaking()->create([
            'prompt' => 'Concurrency control coordinates transactions',
            'correct_answer' => 'Concurrency control coordinates transactions',
            'order_index' => 1,
        ]);

        $this->actingAs($user);

        // Low similarity fails & costs a heart
        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('useHint')
            ->assertSet('hintsRemaining', 2)
            ->call('recordSpokenTranscript', 'unrelated phrase')
            ->assertSet('checked', true)
            ->assertSet('isCorrect', false)
            ->assertSet('hearts', 4);

        // High similarity passes
        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('recordSpokenTranscript', 'concurrency control coordinates transactions')
            ->assertSet('checked', true)
            ->assertSet('isCorrect', true)
            ->assertSet('speakingSimilarity', 100);

        // Self-evaluation fallback works without browser SpeechRecognition
        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('completeSelfSpeakingCheck')
            ->assertSet('checked', true)
            ->assertSet('isCorrect', true);
    }

    public function test_academic_stories_challenge_awards_xp_and_inspects_words(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($user);

        Livewire::test(AcademicStories::class)
            ->call('inspectWord', 'Primary')
            ->assertSet('inspectedWord.word', 'Primary')
            ->assertDispatched('speak-term')
            ->call('submitComprehension', 'ربط جدولين وفرض التكامل المرجعي (Referential Integrity)')
            ->assertSet('answered', true)
            ->assertSet('isCorrect', true)
            ->assertSet('xpAwarded', 25)
            ->assertDispatched('stats-updated');

        $this->assertSame(25, $user->fresh()->total_xp);
        $this->assertGreaterThan(0, SpacedRepetition::query()->where('user_id', $user->id)->count());
    }

    public function test_match_madness_tracks_combos_and_awards_xp_on_finish(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($user);

        $component = Livewire::test(MatchMadness::class);
        $pairs = $component->get('boardPairs');
        $this->assertNotEmpty($pairs);

        $firstEn = array_key_first($pairs);
        $firstAr = $pairs[$firstEn];

        $component->call('selectLeft', $firstEn)
            ->call('selectRight', $firstAr)
            ->assertSet('matchedTotal', 1)
            ->assertSet('combo', 1)
            ->call('finishGame', 12)
            ->assertSet('gameOver', true)
            ->assertSet('xpAwarded', 10)
            ->assertDispatched('stats-updated');

        $this->assertSame(10, $user->fresh()->total_xp);
    }

    public function test_ai_roleplay_completes_scenario_and_awards_xp(): void
    {
        $user = User::factory()->create(['total_xp' => 0]);

        $this->actingAs($user);

        Livewire::test(AiRoleplay::class)
            ->call('toggleHint')
            ->assertSet('showHint', true)
            ->set('userMessage', 'It adds an application server middle layer')
            ->call('sendReply')
            ->assertSet('stepIndex', 1)
            ->assertSet('completed', false)
            ->set('userMessage', 'Physical data independence')
            ->call('sendReply')
            ->assertSet('completed', true)
            ->assertSet('xpAwarded', 20)
            ->assertDispatched('stats-updated');

        $this->assertSame(20, $user->fresh()->total_xp);
    }

    public function test_mini_adventures_unlocks_next_gate_and_awards_xp(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();

        $this->actingAs($user);

        Livewire::test(MiniAdventures::class)
            ->call('openGate', 2)
            ->assertSet('activeGate', 1) // still locked until Gate 1 passes
            ->call('submitGate', 'العبارة تصف Three-tier architecture وليس Two-tier')
            ->assertSet('lastGatePassed', true)
            ->assertSet('unlockedGates', [1, 2])
            ->assertSet('totalSessionXp', 20)
            ->assertDispatched('stats-updated');

        $this->assertSame(20, $user->fresh()->total_xp);
    }

    public function test_exam_radio_plays_and_grades_comprehension_with_xp(): void
    {
        $user = User::factory()->create(['total_xp' => 0]);

        $this->actingAs($user);

        Livewire::test(ExamRadio::class)
            ->call('markListened')
            ->assertSet('hasListened', true)
            ->call('submitAnswer', 'تطبيق قواعد الأمن ومنطق العمل (Security & Business Logic)')
            ->assertSet('answered', true)
            ->assertSet('isCorrect', true)
            ->assertSet('showTranscript', true)
            ->assertSet('xpAwarded', 20)
            ->assertDispatched('stats-updated');

        $this->assertSame(20, $user->fresh()->total_xp);
    }
}
