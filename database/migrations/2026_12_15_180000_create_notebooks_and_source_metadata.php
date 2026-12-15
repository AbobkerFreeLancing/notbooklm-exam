<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notebooks', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->text('description')->nullable();
            $table->string('notebook_ref')->nullable();
            $table->longText('summary')->nullable();
            $table->boolean('is_published')->default(true);
            $table->integer('order_index')->default(1);
            $table->timestamps();
        });

        Schema::table('modules', function (Blueprint $table): void {
            $table->foreignId('notebook_id')->nullable()->after('id')->constrained('notebooks')->nullOnDelete();
            $table->string('source_name')->nullable()->after('notebook_title');
            $table->string('source_type', 20)->nullable()->after('source_name');
            $table->integer('source_order')->nullable()->after('source_type');
            $table->string('source_status', 20)->default('pending')->after('source_order');
        });
    }

    public function down(): void
    {
        Schema::table('modules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('notebook_id');
            $table->dropColumn(['source_name', 'source_type', 'source_order', 'source_status']);
        });

        Schema::dropIfExists('notebooks');
    }
};
