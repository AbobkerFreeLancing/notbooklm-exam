<?php

namespace Tests\Feature;

use App\Livewire\LessonPlayer;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Services\WordDictionaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class WordPopoverAndHintsTest extends TestCase
{
    use RefreshDatabase;

    public function test_word_dictionary_service_resolves_glossary_and_academic_words(): void
    {
        Term::factory()->create([
            'english_term' => 'Schema',
            'arabic_translation' => 'المخطط',
            'explanation' => 'الوصف الهيكلي لقاعدة البيانات.',
        ]);

        $dictionary = app(WordDictionaryService::class);

        $fromGlossary = $dictionary->lookup('Schema');
        $this->assertSame('المخطط', $fromGlossary['translation']);
        $this->assertSame('الوصف الهيكلي لقاعدة البيانات.', $fromGlossary['explanation']);

        $fromBuiltIn = $dictionary->lookup('stored');
        $this->assertStringContainsString('مُخزَّنة', $fromBuiltIn['translation']);

        $stemmed = $dictionary->lookup('tables');
        $this->assertSame('جدول', $stemmed['translation']);

        $tokens = $dictionary->tokenizeForDisplay('Data stored in a two-tier model.');
        $words = collect($tokens)->where('is_word', true)->pluck('text')->values()->all();
        $this->assertSame(['Data', 'stored', 'in', 'a', 'two-tier', 'model'], $words);
    }

    public function test_lesson_player_tap_to_translate_popover_fetches_word_and_pronounces_it(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);

        Question::factory()->fillBlank(
            prompt: 'The data stored in a database at a particular moment is called a ___.',
            correctAnswer: 'database instance',
            options: ['database instance', 'primary key', 'schema definition', 'sequential access'],
        )->create([
            'lesson_id' => $lesson->id,
            'order_index' => 1,
        ]);

        $this->actingAs($user);

        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSee('stored')
            ->call('inspectWord', 'stored')
            ->assertSet('inspectedWord.word', 'stored')
            ->assertSet('inspectedWord.translation', 'مُخزَّنة / محفوظة')
            ->assertDispatched('speak-term', text: 'stored')
            ->assertSee('مُخزَّنة / محفوظة')
            ->call('closeWordPopover')
            ->assertSet('inspectedWord', null);
    }

    public function test_limited_hints_decrement_block_reuse_and_allow_xp_exchange(): void
    {
        $user = User::factory()->create(['total_xp' => 20]);
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);

        Question::factory()->multipleChoice(
            prompt: 'What does "Concurrency Control" mean?',
            options: ['التحكم في التزامن', 'فهرسة البيانات', 'نسخ احتياطي', 'تجزئة الجدول'],
            correctAnswer: 'التحكم في التزامن',
        )->create(['lesson_id' => $lesson->id, 'order_index' => 1]);

        Question::factory()->fillBlank(
            prompt: 'The data stored at a particular moment is a ___.',
            correctAnswer: 'database instance',
            options: ['database instance', 'primary key', 'relational model', 'query processor'],
        )->create(['lesson_id' => $lesson->id, 'order_index' => 2]);

        Question::factory()->translation(
            prompt: 'Translate: Three-tier architecture',
            correctAnswer: 'المعمارية ثلاثية الطبقات',
        )->create(['lesson_id' => $lesson->id, 'options' => ['المعمارية', 'ثلاثية', 'الطبقات', 'البيانات'], 'order_index' => 3]);

        Question::factory()->wordMatching([
            'Sequential access' => 'الوصول التسلسلي',
            'Direct access' => 'الوصول المباشر',
        ])->create(['lesson_id' => $lesson->id, 'order_index' => 4]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSet('hintsRemaining', 3);

        // Q1: MultipleChoice hint eliminates 2 wrong options & blocks second hint on same question
        $player->call('useHint')
            ->assertSet('hintsRemaining', 2)
            ->assertSet('hintUsedForCurrent', true);
        $this->assertCount(2, $player->get('eliminatedOptions'));

        // Calling useHint again on Q1 must not decrement below 2
        $player->call('useHint')->assertSet('hintsRemaining', 2);

        // Answer Q1 and advance to Q2 (FillBlank)
        $player->call('selectOption', 'التحكم في التزامن')
            ->call('checkAnswer')
            ->call('nextQuestion')
            ->assertSet('hintUsedForCurrent', false);

        // Q2: FillBlank hint reveals first letter & length (17 chars) -> hintsRemaining = 1
        $player->call('useHint')
            ->assertSet('hintsRemaining', 1)
            ->assertSee('D...')
            ->assertSee('17');

        // Advance to Q3 (Translation)
        $player->call('selectOption', 'database instance')
            ->call('checkAnswer')
            ->call('nextQuestion');

        // Q3: Translation hint reveals first 2 words -> hintsRemaining = 0
        $player->call('useHint')
            ->assertSet('hintsRemaining', 0)
            ->assertSee('المعمارية ثلاثية');

        // Advance to Q4 (WordMatching)
        $player->call('addWordFromBank', 0)
            ->call('addWordFromBank', 1)
            ->call('addWordFromBank', 2)
            ->call('checkAnswer')
            ->call('nextQuestion');

        // At 0 hints, useHint is blocked
        $player->call('useHint')
            ->assertSet('hintsRemaining', 0)
            ->assertSet('hintUsedForCurrent', false);

        // Exchange 15 XP for +1 hint (20 -> 5 XP), then use it on WordMatching!
        $player->call('buyExtraHint')
            ->assertSet('hintsRemaining', 1)
            ->assertDispatched('stats-updated');
        $this->assertSame(5, $user->fresh()->total_xp);

        $player->call('useHint')
            ->assertSet('hintsRemaining', 0)
            ->assertSet('hintUsedForCurrent', true);
        $this->assertNotEmpty($player->get('hintedMatchPair'));

        // Buying another hint with only 5 XP fails gracefully
        $player->call('buyExtraHint')
            ->assertSet('hintsRemaining', 0)
            ->assertNotSet('hintErrorMessage', null);
    }

    public function test_lesson_player_renders_full_sentence_audio_and_ltr_sentence_containers(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);
        $term = Term::factory()->create(['module_id' => $module->id, 'english_term' => 'Three-tier architecture']);

        // 1. Pure English FillBlank prompt
        Question::factory()->fillBlank(
            prompt: 'The data stored in a database at a particular moment is called a ___.',
            correctAnswer: 'database instance',
            options: ['database instance', 'primary key'],
        )->create(['lesson_id' => $lesson->id, 'order_index' => 1]);

        // 2. Pure English MultipleChoice prompt
        Question::factory()->multipleChoice(
            prompt: 'Which layer sits between the client and the database?',
            options: ['Application Server', 'Disk'],
            correctAnswer: 'Application Server',
        )->create(['lesson_id' => $lesson->id, 'order_index' => 2]);

        // 3. Mixed Arabic + English prompt
        Question::factory()->translation(
            prompt: 'رتّب الترجمة العربية لمصطلح: Three-tier architecture',
            correctAnswer: 'المعمارية ثلاثية الطبقات',
        )->create([
            'lesson_id' => $lesson->id,
            'term_id' => $term->id,
            'options' => ['المعمارية', 'ثلاثية', 'الطبقات'],
            'order_index' => 3,
        ]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSee('نطق الجملة كاملة')
            ->assertSee('speakSentence')
            ->assertSee('The data stored in a database at a particular moment is called a blank.')
            ->assertSee('dir="ltr"', escape: false);

        // Advance to pure English multiple choice question
        $player->call('selectOption', 'database instance')
            ->call('checkAnswer')
            ->call('nextQuestion')
            ->assertSee('Which layer sits between the client and the database?')
            ->assertSee('speakSentence')
            ->assertSee('dir="ltr" style="unicode-bidi: isolate;"', escape: false);

        // Advance to mixed Arabic + English question -> English run isolated in <span dir="ltr">
        $player->call('selectOption', 'Application Server')
            ->call('checkAnswer')
            ->call('nextQuestion')
            ->assertSee('Three-tier')
            ->assertSee('architecture')
            ->assertSee('dir="ltr" style="unicode-bidi: isolate;"', escape: false);
    }

    public function test_hint_action_executes_with_zero_queries_and_renders_optimistic_ui(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create();
        $lesson = Lesson::factory()->create(['module_id' => $module->id]);

        Question::factory()->multipleChoice(
            prompt: 'Which mechanism ensures concurrent transaction safety?',
            options: ['Concurrency control', 'Magnetic tape', 'Random disk', 'Plain text'],
            correctAnswer: 'Concurrency control',
        )->create(['lesson_id' => $lesson->id, 'order_index' => 1]);

        $this->actingAs($user);

        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson]);

        // Precomputed hint data and optimistic UI hooks are rendered immediately on initial load
        $questions = $player->get('questions');
        $this->assertNotEmpty($questions[0]['precomputed_hint']);
        $this->assertCount(2, $questions[0]['hint_eliminated_options']);

        $player->assertSee('triggerOptimisticHint')
            ->assertSee('hint-box-')
            ->assertSee('mc-opt-')
            ->assertSee('wire:loading', escape: false);

        // Clicking useHint executes ZERO SQL queries on the database
        DB::flushQueryLog();
        DB::enableQueryLog();
        $player->call('useHint');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queries);
        $player->assertSet('hintsRemaining', 2)
            ->assertSet('hintUsedForCurrent', true);
    }
}
