<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->boolean('is_published')->default(true)->after('xp_reward');
            $table->index(['module_id', 'is_published', 'order_index'], 'lessons_module_published_order_idx');
        });

        Schema::table('terms', function (Blueprint $table) {
            $table->index(['module_id', 'english_term'], 'terms_module_english_idx');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->index(['lesson_id', 'order_index'], 'questions_lesson_order_idx');
            $table->index('term_id', 'questions_term_idx');
            $table->index('type', 'questions_type_idx');
        });

        Schema::table('user_lesson_progress', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'user_lesson_progress_user_status_idx');
        });

        Schema::table('spaced_repetitions', function (Blueprint $table) {
            $table->index(['user_id', 'next_review_at'], 'spaced_repetitions_user_due_idx');
        });

        Schema::table('daily_logs', function (Blueprint $table) {
            $table->index(['user_id', 'activity_date'], 'daily_logs_user_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_logs', function (Blueprint $table) {
            $table->dropIndex('daily_logs_user_date_idx');
        });

        Schema::table('spaced_repetitions', function (Blueprint $table) {
            $table->dropIndex('spaced_repetitions_user_due_idx');
        });

        Schema::table('user_lesson_progress', function (Blueprint $table) {
            $table->dropIndex('user_lesson_progress_user_status_idx');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_type_idx');
            $table->dropIndex('questions_term_idx');
            $table->dropIndex('questions_lesson_order_idx');
        });

        Schema::table('terms', function (Blueprint $table) {
            $table->dropIndex('terms_module_english_idx');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropIndex('lessons_module_published_order_idx');
            $table->dropColumn('is_published');
        });
    }
};
