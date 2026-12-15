<?php

namespace Tests\Feature;

use App\Livewire\Glossary;
use App\Livewire\SmartReview;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use App\Services\QuestionGeneratorService;
use App\Services\SpacedRepetitionService;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GlossaryAndReviewEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_generator_prevents_duplicate_questions_and_attaches_explanations(): void
    {
        $generator = app(QuestionGeneratorService::class);
        $chunks = [
            ['index' => 1, 'title' => 'Keys', 'content' => 'A Primary key uniquely identifies each row in a table.'],
        ];
        $terms = [
            [
                'english_term' => 'Primary key',
                'arabic_translation' => 'المفتاح الأساسي',
                'phonetic' => null,
                'context_example' => 'A Primary key uniquely identifies each row in a table.',
                'explanation' => 'عمود يميز كل صف بشكل فريد ولا يقبل التكرار.',
            ],
            [
                // Duplicate term entry should not emit duplicate questions
                'english_term' => 'Primary key',
                'arabic_translation' => 'المفتاح الأساسي',
                'phonetic' => null,
                'context_example' => 'A Primary key uniquely identifies each row in a table.',
                'explanation' => 'عمود يميز كل صف بشكل فريد ولا يقبل التكرار.',
            ],
        ];

        $generated = $generator->generateDraftQuestions($chunks, $terms);
        $signatures = array_map(
            fn (array $q): string => QuestionGeneratorService::questionSignature($q['type'], $q['prompt']),
            $generated,
        );

        $this->assertCount(2, $generated);
        $this->assertCount(count(array_unique($signatures)), $signatures);
        $this->assertSame('عمود يميز كل صف بشكل فريد ولا يقبل التكرار.', $generated[0]['hint']);
    }

    public function test_glossary_filters_by_module_searches_explanation_and_shows_review_count_and_quick_practice(): void
    {
        $user = User::factory()->create();
        $module1 = Module::factory()->create(['title_ar' => 'وحدة البنية', 'order_index' => 1]);
        $module2 = Module::factory()->create(['title_ar' => 'وحدة المعاملات', 'order_index' => 2]);
        $lesson1 = Lesson::factory()->create(['module_id' => $module1->id]);

        $term1 = Term::factory()->create([
            'module_id' => $module1->id,
            'english_term' => 'Primary key',
            'arabic_translation' => 'المفتاح الأساسي',
            'explanation' => 'معرف فريد يمنع تكرار الصفوف داخل الجدول.',
        ]);
        $term2 = Term::factory()->create([
            'module_id' => $module2->id,
            'english_term' => 'Deadlock',
            'arabic_translation' => 'الجمود المتبادل',
            'explanation' => 'توقف متبادل بين معاملتين بانتظار الأقفال.',
        ]);

        Question::factory()->create(['lesson_id' => $lesson1->id, 'term_id' => $term1->id]);
        SpacedRepetition::query()->create([
            'user_id' => $user->id,
            'term_id' => $term1->id,
            'repetitions' => 3,
            'interval' => 6,
            'ease_factor' => 2.50,
            'next_review_at' => now()->addDays(6),
        ]);

        $this->actingAs($user);

        Livewire::test(Glossary::class)
            ->assertSee('Primary key')
            ->assertSee('تمت مراجعته: 3 مرة')
            ->assertSee('تدريب سريع')
            ->assertSee(route('review', ['term' => $term1->id]))
            ->call('selectModule', $module2->id)
            ->assertSee('Deadlock')
            ->assertDontSee('Primary key')
            ->call('selectModule', null)
            ->set('search', 'يمنع تكرار الصفوف')
            ->assertSee('Primary key')
            ->assertDontSee('Deadlock');
    }

    public function test_smart_review_updates_spaced_repetition_and_awards_xp_immediately_and_supports_focus_term(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $dueQuestions = app(SpacedRepetitionService::class)->getDueQuestions($user, 10);
        $firstQuestion = $dueQuestions->first();
        $this->assertNotNull($firstQuestion);

        $this->actingAs($user);

        $review = Livewire::test(SmartReview::class)
            ->assertSet('dueSummaryCount', $dueQuestions->count())
            ->assertSee('الأسئلة المستحقة للمراجعة اليوم');

        if ($firstQuestion->type->value === 'word_matching') {
            foreach (json_decode($firstQuestion->correct_answer, true) as $en => $ar) {
                $review->call('selectMatchLeft', $en)->call('selectMatchRight', $ar);
            }
        } elseif ($firstQuestion->type->value === 'translation') {
            foreach (explode(' ', $firstQuestion->correct_answer) as $word) {
                $idx = array_search($word, $firstQuestion->options, true);
                $review->call('addWordFromBank', $idx);
            }
            $review->call('checkAnswer');
        } else {
            $review->call('selectOption', $firstQuestion->correct_answer)
                ->call('checkAnswer');
        }

        // Immediately updates SpacedRepetition & awards 5 XP on checkAnswer
        $review->assertSet('isCorrect', true)
            ->assertSet('sessionXpEarned', 5);

        $this->assertSame(5, $user->fresh()->total_xp);
        $card = SpacedRepetition::query()
            ->where('user_id', $user->id)
            ->where('term_id', $firstQuestion->term_id)
            ->firstOrFail();
        $this->assertSame(1, $card->repetitions);

        // Focused quick practice via /review?term={id}
        $targetTerm = Term::query()->whereHas('questions')->firstOrFail();
        $focused = Livewire::withQueryParams(['term' => $targetTerm->id])
            ->test(SmartReview::class)
            ->assertSet('focusTermId', $targetTerm->id)
            ->assertSet('focusTermTitle', $targetTerm->english_term)
            ->assertSee('تدريب سريع على المصطلح');

        $this->assertNotEmpty($focused->get('questions'));
    }
}
