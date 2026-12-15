<?php

namespace Tests\Feature;

use App\Livewire\LearningPath;
use App\Livewire\LectureImport;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notebook;
use App\Models\Question;
use App\Models\User;
use App\Services\NotebookBundleImportService;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class NotebookBundleImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_notebook_bundle_service_splits_sources_list_with_summary_into_eight_independent_modules(): void
    {
        config(['services.gemini.api_key' => null]);

        $sourcesList = implode("\n", [
            'ch1_نسخة (1).pdf',
            'ch2_نسخة (1).pdf',
            'ch4_نسخة (1).pdf',
            'ch6 (1).pdf',
            'Lec07.pptx',
            'المحاضرة الثالثة.pdf',
            'المحاضرة الرابعة والخامسة.pdf',
            'المحاضرة الخامسة.pdf',
        ]);

        $summary = <<<'TEXT'
Two-tier architecture connects client directly to DBMS. Three-tier architecture adds an application server.

Schema definition specifies tables and integrity constraints. Data independence protects applications.

Primary key identifies each row uniquely. Foreign key enforces referential integrity.

Normalization reduces data redundancy. Indexing speeds up query execution.

Concurrency control coordinates transactions safely. Deadlock occurs when transactions wait for locks.

Database Administrator manages permissions and backups. Query optimizer selects the fastest plan.

Sequential access reads records in order on magnetic tapes. Relational model organizes data in tables.

Atomicity ensures all-or-nothing execution of every database transaction.
TEXT;

        $service = app(NotebookBundleImportService::class);
        $result = $service->importBundle(
            notebookTitle: 'نظام إدارة قواعد البيانات (DBMS)',
            summaryText: $summary,
            sourcesInput: $sourcesList,
            notebookRef: 'notebooklm://dbms-full',
            lessonsPerSource: 1,
        );

        $this->assertInstanceOf(Notebook::class, $result['notebook']);
        $this->assertCount(8, $result['modules']);
        $this->assertSame(8, $result['lessons_saved']);
        $this->assertGreaterThanOrEqual(8, $result['questions_saved']);

        $first = $result['modules'][0];
        $fifth = $result['modules'][4];
        $this->assertSame('ch1_نسخة (1).pdf', $first->source_name);
        $this->assertSame('PDF', $first->source_type);
        $this->assertSame(1, $first->source_order);
        $this->assertSame('pending', $first->source_status);

        $this->assertSame('Lec07.pptx', $fifth->source_name);
        $this->assertSame('PPTX', $fifth->source_type);
        $this->assertSame(5, $fifth->source_order);

        $allHashes = Question::query()
            ->whereIn('lesson_id', Lesson::query()->whereIn('module_id', collect($result['modules'])->pluck('id'))->pluck('id'))
            ->pluck('question_hash')
            ->all();

        $this->assertSame(count($allHashes), count(array_unique($allHashes)));
    }

    public function test_notebook_bundle_service_handles_explicit_delimiters_and_uploaded_pdf_files(): void
    {
        config(['services.gemini.api_key' => null]);

        $pdfFile = UploadedFile::fake()->createWithContent(
            'uploaded_ch1.pdf',
            $this->buildSimplePdf('Concurrency control coordinates simultaneous transactions safely.'),
        );

        $explicitBlocks = <<<'TEXT'
=== Source: Lec07.pptx ===
Normalization reduces redundancy and update anomalies across tables.

=== Source: المحاضرة الثالثة.pdf ===
Primary key uniquely identifies each row in a relational table.
TEXT;

        $service = app(NotebookBundleImportService::class);
        $result = $service->importBundle(
            notebookTitle: 'Mixed Sources Notebook',
            summaryText: '',
            sourcesInput: $explicitBlocks,
            uploadedFiles: [$pdfFile],
            lessonsPerSource: 1,
        );

        $this->assertCount(3, $result['modules']);
        $this->assertSame('uploaded_ch1.pdf', $result['modules'][0]->source_name);
        $this->assertSame('PDF', $result['modules'][0]->source_type);
        $this->assertSame('Lec07.pptx', $result['modules'][1]->source_name);
        $this->assertSame('PPTX', $result['modules'][1]->source_type);
        $this->assertSame('المحاضرة الثالثة.pdf', $result['modules'][2]->source_name);
    }

    public function test_lecture_import_bundle_ui_and_learning_path_display_source_tracks_and_collapse(): void
    {
        config(['services.gemini.api_key' => null]);

        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(LectureImport::class)
            ->call('switchImportMode', 'bundle')
            ->assertSet('importMode', 'bundle')
            ->set('bundleNotebookTitle', 'DBMS Midterms')
            ->set('bundleSummaryText', "Two-tier architecture connects client directly.\n\nConcurrency control isolates transactions.\n\nPrimary key identifies records.")
            ->set('bundleSourcesInput', "ch1_نسخة (1).pdf\nLec07.pptx\nالمحاضرة الثالثة.pdf")
            ->call('importNotebookBundle')
            ->assertSet('errorMessage', null)
            ->assertCount('importedBundlePreview', 3);

        $notebook = Notebook::query()->where('title', 'DBMS Midterms')->firstOrFail();
        $firstModule = Module::query()->where('notebook_id', $notebook->id)->orderBy('source_order')->firstOrFail();
        $firstLesson = $firstModule->lessons()->firstOrFail();

        // LearningPath displays notebook header, source badges, types, and supports collapsing
        $path = Livewire::test(LearningPath::class)
            ->assertSee('دفتر المصادر المتكامل')
            ->assertSee('ch1_نسخة (1).pdf')
            ->assertSee('Lec07.pptx')
            ->assertSee('PDF')
            ->assertSee('PPTX')
            ->assertSee($firstLesson->title_ar);

        $path->call('toggleModuleCollapse', $firstModule->id)
            ->assertSet("collapsedModules.{$firstModule->id}", true)
            ->assertDontSee($firstLesson->title_ar);

        $path->call('toggleModuleCollapse', $firstModule->id)
            ->assertSee($firstLesson->title_ar);

        // Completing the module's lesson updates module source_status to completed
        app(ProgressService::class)->completeLesson($user, $firstLesson, 100);
        $this->assertSame('completed', $firstModule->fresh()->source_status);
    }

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
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
