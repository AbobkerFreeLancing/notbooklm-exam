<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->string('notebook_title')->nullable()->after('description');
            $table->string('notebook_ref')->nullable()->after('notebook_title');
            $table->longText('source_content')->nullable()->after('notebook_ref');
            $table->text('source_excerpt')->nullable()->after('source_content');
        });

        Schema::table('lessons', function (Blueprint $table): void {
            $table->text('source_excerpt')->nullable()->after('xp_reward');
            $table->string('focus_angle')->nullable()->after('source_excerpt');
        });

        Schema::table('questions', function (Blueprint $table): void {
            $table->string('question_hash', 64)->nullable()->index()->after('order_index');
        });

        Schema::create('user_question_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->string('question_hash', 64)->index();
            $table->string('prompt_preview')->nullable();
            $table->timestamp('seen_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'lesson_id', 'question_hash'], 'user_lesson_qhash_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_question_histories');

        Schema::table('questions', function (Blueprint $table): void {
            $table->dropIndex(['question_hash']);
            $table->dropColumn('question_hash');
        });

        Schema::table('lessons', function (Blueprint $table): void {
            $table->dropColumn(['source_excerpt', 'focus_angle']);
        });

        Schema::table('modules', function (Blueprint $table): void {
            $table->dropColumn(['notebook_title', 'notebook_ref', 'source_content', 'source_excerpt']);
        });
    }
};
