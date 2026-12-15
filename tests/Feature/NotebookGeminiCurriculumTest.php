<?php

namespace Tests\Feature;

use App\Livewire\LearningPath;
use App\Livewire\LectureImport;
use App\Livewire\LessonPlayer;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use App\Models\UserQuestionHistory;
use App\Services\GeminiCurriculumService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class NotebookGeminiCurriculumTest extends TestCase
{
    use RefreshDatabase;

    public function test_gemini_curriculum_service_uses_http_fake_and_filters_duplicate_questions(): void
    {
        config([
            'services.gemini.api_key' => 'fake-gemini-key',
            'services.gemini.model' => 'gemini-2.5-flash',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $duplicatePrompt = 'What is Schema definition in DBMS?';

        $fakePayload = [
            'terms' => [
                [
                    'english_term' => 'Referential Integrity',
                    'arabic_translation' => 'التكامل المرجعي',
                    'phonetic' => 'ˌrefəˈrenʃəl ɪnˈteɡrəti',
                    'context_example' => 'Referential Integrity ensures foreign keys match primary keys.',
                    'explanation' => 'قيد يضمن تطابق قيم المفتاح الأجنبي مع المفتاح الأساسي.',
                ],
            ],
            'questions' => [
                [
                    'english_term' => 'Schema definition',
                    'type' => 'multiple_choice',
                    'prompt' => $duplicatePrompt,
                    'options' => ['تعريف المخطط', 'الجمود المتبادل'],
                    'correct_answer' => 'تعريف المخطط',
                    'hint' => 'مكرر ويجب استبعاده',
                ],
                [
                    'english_term' => 'Referential Integrity',
                    'type' => 'multiple_choice',
                    'prompt' => 'In relational databases, what does Referential Integrity enforce?',
                    'options' => ['التكامل المرجعي بين الجداول', 'الوصول التسلسلي فقط'],
                    'correct_answer' => 'التكامل المرجعي بين الجداول',
                    'hint' => 'يمنع وجود مفاتيح أجنبية يتيمة في الجداول المرتبطة.',
                ],
                [
                    'english_term' => 'Referential Integrity',
                    'type' => 'fill_in_the_blank',
                    'prompt' => '___ ensures every foreign key value points to an existing primary key.',
                    'options' => ['Referential Integrity', 'Deadlock', 'Sequential access'],
                    'correct_answer' => 'Referential Integrity',
                    'hint' => 'سؤال متكرر في اختبارات تصميم الجداول العلائقية.',
                ],
                [
                    'english_term' => 'Referential Integrity',
                    'type' => 'translation',
                    'prompt' => 'Referential Integrity',
                    'options' => ['التكامل', 'المرجعي', 'الجمود'],
                    'correct_answer' => 'التكامل المرجعي',
                    'hint' => 'يربط بين Primary Key و Foreign Key.',
                ],
            ],
        ];

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode($fakePayload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = app(GeminiCurriculumService::class);
        $result = $service->generateFreshQuestions(
            sourceText: 'NotebookLM summary covering Referential Integrity and Schema definition.',
            excludeQuestions: [$duplicatePrompt],
            seenHashes: [],
            difficulty: 'intermediate',
            focusAngle: 'exam_scenarios',
            count: 3,
        );

        $this->assertTrue($result['used_gemini']);
        $this->assertSame('gemini-2.5-flash', $result['model']);
        $this->assertCount(3, $result['questions']);

        $prompts = collect($result['questions'])->pluck('prompt')->all();
        $this->assertNotContains($duplicatePrompt, $prompts);
        $this->assertContains('In relational databases, what does Referential Integrity enforce?', $prompts);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'gemini-2.5-flash:generateContent')
            && str_contains(json_encode($request->data()), 'Referential Integrity'));
    }

    public function test_gemini_fallback_works_on_http_error_and_avoids_duplicates_across_rounds(): void
    {
        config([
            'services.gemini.api_key' => 'broken-key',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            '*' => Http::response(['error' => 'quota exceeded'], 429),
        ]);

        $service = app(GeminiCurriculumService::class);
        $sourceText = 'Concurrency control coordinates transactions. Data independence protects applications. Primary key identifies rows.';

        $seenHashes = [];
        $seenPrompts = [];
        $allGeneratedHashes = [];

        for ($round = 1; $round <= 3; $round++) {
            $roundResult = $service->generateFreshQuestions(
                sourceText: $sourceText,
                excludeQuestions: $seenPrompts,
                seenHashes: $seenHashes,
                difficulty: 'intermediate',
                focusAngle: 'exam_scenarios',
                count: 4,
            );

            $this->assertFalse($roundResult['used_gemini']);
            $this->assertSame('local-fallback', $roundResult['model']);
            $this->assertNotEmpty($roundResult['questions']);

            foreach ($roundResult['questions'] as $q) {
                $this->assertNotContains($q['question_hash'], $allGeneratedHashes);
                $allGeneratedHashes[] = $q['question_hash'];
                $seenHashes[] = $q['question_hash'];
                $seenPrompts[] = $q['prompt'];
            }
        }

        $this->assertSame(count($allGeneratedHashes), count(array_unique($allGeneratedHashes)));
    }

    public function test_lecture_import_creates_notebook_linked_module_and_displays_on_learning_path(): void
    {
        config(['services.gemini.api_key' => null]);

        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(LectureImport::class)
            ->set('notebookTitle', 'DBMS NotebookLM Ch.3')
            ->set('notebookRef', 'notebooklm://dbms-ch3')
            ->set('focusAngle', 'term_comparison')
            ->set('difficulty', 'intermediate')
            ->set('lessonsToGenerate', 2)
            ->set('lectureText', "Concurrency control prevents transaction conflicts.\n\nSchema definition specifies relational structure.\n\nDeadlock happens when two transactions block each other.")
            ->call('generateNotebookPath')
            ->assertSet('errorMessage', null);

        $module = Module::query()->where('notebook_title', 'DBMS NotebookLM Ch.3')->firstOrFail();
        $this->assertSame('notebooklm://dbms-ch3', $module->notebook_ref);
        $this->assertNotEmpty($module->source_content);
        $this->assertCount(2, $module->lessons);

        $allHashes = Question::query()
            ->whereIn('lesson_id', $module->lessons->pluck('id'))
            ->pluck('question_hash')
            ->all();
        $this->assertGreaterThanOrEqual(6, count($allHashes));
        $this->assertSame(count($allHashes), count(array_unique($allHashes)));

        Livewire::test(LearningPath::class)
            ->assertSee('DBMS NotebookLM Ch.3');
    }

    public function test_lesson_player_records_question_history_and_generates_fresh_round(): void
    {
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'terms' => [
                                            [
                                                'english_term' => 'Concurrency control',
                                                'arabic_translation' => 'التحكم في التزامن',
                                                'explanation' => 'منع تداخل المعاملات المتزامنة.',
                                            ],
                                        ],
                                        'questions' => [
                                            [
                                                'english_term' => 'Concurrency control',
                                                'type' => 'multiple_choice',
                                                'prompt' => 'Fresh Gemini Q1: How does DBMS prevent dirty reads across concurrent transactions?',
                                                'options' => ['Concurrency control', 'Sequential access'],
                                                'correct_answer' => 'Concurrency control',
                                                'hint' => 'Concurrency control coordinates locking and isolation.',
                                            ],
                                            [
                                                'english_term' => 'Concurrency control',
                                                'type' => 'fill_in_the_blank',
                                                'prompt' => 'Fresh Gemini Q2: Isolation protocols belong to ___ in DBMS.',
                                                'options' => ['Concurrency control', 'Normalization'],
                                                'correct_answer' => 'Concurrency control',
                                                'hint' => 'التحكم في التزامن يحمي عزل المعاملات.',
                                            ],
                                        ],
                                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['hearts' => 5]);
        $module = Module::factory()->create([
            'notebook_title' => 'Transactions Notebook',
            'source_content' => 'Concurrency control ensures safe simultaneous execution of transactions.',
            'source_excerpt' => 'Concurrency control ensures safe simultaneous execution.',
        ]);
        $lesson = Lesson::factory()->for($module)->create(['is_published' => true]);
        $term = Term::factory()->for($module)->create([
            'english_term' => 'Concurrency control',
            'arabic_translation' => 'التحكم في التزامن',
        ]);
        $initialQuestion = Question::factory()->for($lesson)->for($term)->create([
            'prompt' => 'Initial Question: What manages concurrent transactions?',
            'options' => ['Concurrency control', 'Schema definition'],
            'correct_answer' => 'Concurrency control',
            'order_index' => 1,
        ]);

        UserLessonProgress::query()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'status' => 'completed',
            'score_percentage' => 100,
            'attempts' => 1,
            'completed_at' => now(),
        ]);

        $this->actingAs($user);

        // Answering initial question logs user_question_histories
        $player = Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->call('selectOption', 'Concurrency control')
            ->call('checkAnswer')
            ->call('nextQuestion')
            ->assertSet('completed', true);

        $this->assertDatabaseHas('user_question_histories', [
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'question_hash' => $initialQuestion->fresh()->question_hash,
        ]);
        $this->assertSame(1, UserQuestionHistory::query()->where('user_id', $user->id)->count());

        // Trigger fresh round from completion screen
        $player->call('generateFreshRound')
            ->assertSet('completed', false)
            ->assertSee('Gemini Fresh Deck');

        $freshQuestions = $player->get('questions');
        $freshPrompts = collect($freshQuestions)->pluck('prompt')->all();

        $this->assertNotContains('Initial Question: What manages concurrent transactions?', $freshPrompts);
        $this->assertContains('Fresh Gemini Q1: How does DBMS prevent dirty reads across concurrent transactions?', $freshPrompts);
        $this->assertContains('Fresh Gemini Q2: Isolation protocols belong to ___ in DBMS.', $freshPrompts);

        // Fresh query parameter route works end-to-end
        $this->get(route('lesson.play', ['lesson' => $lesson, 'fresh' => 1]))
            ->assertOk()
            ->assertSee('Gemini Fresh Deck');
    }
}
