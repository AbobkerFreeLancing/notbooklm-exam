<?php

namespace Tests\Feature;

use App\Livewire\LearningPath;
use App\Livewire\LectureImport;
use App\Livewire\LessonPlayer;
use App\Livewire\SmartReview;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\User;
use App\Services\LectureImportService;
use Database\Seeders\DatabaseCourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class LectureImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_ingestion_extracts_chunks_terms_and_generates_three_question_types(): void
    {
        $pdfPath = tempnam(sys_get_temp_dir(), 'lec_').'.pdf';
        file_put_contents($pdfPath, $this->buildSimplePdf('Concurrency control coordinates transactions. Schema definition defines tables. Normalization reduces redundancy.'));

        try {
            $service = app(LectureImportService::class);
            $text = $service->extractTextFromPdf($pdfPath);
            $prepared = $service->prepareFromText($text);

            $this->assertNotEmpty($prepared['chunks']);
            $this->assertGreaterThanOrEqual(3, count($prepared['terms']));
            $this->assertGreaterThanOrEqual(4, count($prepared['questions']));

            $types = collect($prepared['questions'])->pluck('type')->unique()->values()->all();
            $this->assertContains('multiple_choice', $types);
            $this->assertContains('translation', $types);
            $this->assertContains('fill_blank', $types);

            foreach ($prepared['questions'] as $question) {
                $this->assertNotEmpty($question['hint']);
            }
        } finally {
            @unlink($pdfPath);
        }
    }

    public function test_livewire_lecture_import_saves_draft_and_publishes_to_learning_path(): void
    {
        $user = User::factory()->create();
        $module = Module::factory()->create([
            'title' => 'Normalization & Keys',
            'title_ar' => 'التطبيع والمفاتيح',
            'order_index' => 1,
        ]);

        $pdfFile = UploadedFile::fake()->createWithContent(
            'lecture-keys.pdf',
            $this->buildSimplePdf('Primary key uniquely identifies rows. Foreign key enforces referential integrity. Normalization reduces data redundancy.'),
        );

        $this->actingAs($user);

        $component = Livewire::test(LectureImport::class)
            ->set('moduleId', $module->id)
            ->set('lessonTitle', 'Keys & Normal Forms')
            ->set('lessonTitleAr', 'المفاتيح والتطبيع')
            ->set('pdfFile', $pdfFile)
            ->call('extract')
            ->assertSet('hasExtracted', true);

        $this->assertGreaterThanOrEqual(2, count($component->get('draftTerms')));
        $this->assertGreaterThanOrEqual(3, count($component->get('draftQuestions')));

        // Edit first question hint & save as unpublished draft
        $component->set('draftQuestions.0.hint', 'شرح مخصص من المحاضر')
            ->call('saveDraft');

        $draftLesson = Lesson::query()->where('title', 'Keys & Normal Forms')->firstOrFail();
        $this->assertFalse($draftLesson->is_published);
        $this->assertDatabaseHas('questions', [
            'lesson_id' => $draftLesson->id,
            'hint' => 'شرح مخصص من المحاضر',
        ]);

        // Unpublished draft must not show on /learn yet
        Livewire::test(LearningPath::class)
            ->assertDontSee('المفاتيح والتطبيع');

        // Publish the draft from admin panel
        $component->call('publishExistingLesson', $draftLesson->id);
        $this->assertTrue($draftLesson->fresh()->is_published);

        Livewire::test(LearningPath::class)
            ->assertSee('المفاتيح والتطبيع');
    }

    public function test_zero_hearts_shows_recovery_options_and_smart_review_restores_one_heart(): void
    {
        $this->seed(DatabaseCourseSeeder::class);
        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $user->update(['hearts' => 0, 'hearts_updated_at' => now()->subMinutes(15)]);

        $lesson = Lesson::query()->where('is_published', true)->firstOrFail();

        $this->actingAs($user);

        // Lesson player blocks play when hearts = 0 and shows quick review & wait recharge options
        Livewire::test(LessonPlayer::class, ['lesson' => $lesson])
            ->assertSet('failedOutOfHearts', true)
            ->assertSee('مراجعة سريعة لتعويض قلب')
            ->assertSee('انتظار الشحن');

        // User can still enter SmartReview at 0 hearts and earn +1 heart on completion
        $review = Livewire::test(SmartReview::class)
            ->assertSet('isReviewMode', true)
            ->assertSet('failedOutOfHearts', false);

        $questions = $review->get('questions');
        $this->assertNotEmpty($questions);

        foreach ($questions as $qData) {
            $question = Question::query()->findOrFail($qData['id']);
            if ($question->type->value === 'word_matching') {
                foreach (json_decode($question->correct_answer, true) as $en => $ar) {
                    $review->call('selectMatchLeft', $en)->call('selectMatchRight', $ar);
                }
            } elseif (in_array($question->type->value, ['translation', 'dictation'], true)) {
                foreach (explode(' ', $question->correct_answer) as $word) {
                    $idx = array_search($word, $question->options, true);
                    $review->call('addWordFromBank', $idx);
                }
                $review->call('checkAnswer');
            } elseif ($question->type->value === 'speaking') {
                $review->call('recordSpokenTranscript', $question->correct_answer)
                    ->call('checkAnswer');
            } else {
                $review->call('selectOption', $question->correct_answer)
                    ->call('checkAnswer');
            }

            $review->call('nextQuestion');
        }

        $review->assertSet('completed', true)
            ->assertSet('completionSummary.heart_earned', true);

        $this->assertSame(1, $user->fresh()->hearts);
    }

    /**
     * Build a minimal valid PDF 1.4 binary containing the provided ASCII text.
     */
    private function buildSimplePdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 50 750 Td ({$escaped}) Tj ET";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
