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
        Schema::table('questions', function (Blueprint $table) {
            $table->enum('type', [
                'multiple_choice',
                'translation',
                'fill_blank',
                'listening',
                'word_matching',
                'dictation',
                'speaking',
            ])->change();
            $table->string('image_url')->nullable()->after('audio_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('image_url');
            $table->enum('type', [
                'multiple_choice',
                'translation',
                'fill_blank',
                'listening',
                'word_matching',
            ])->change();
        });
    }
};
