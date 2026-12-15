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
        Schema::table('users', function (Blueprint $table) {
            $table->integer('total_xp')->default(0)->after('password');
            $table->integer('current_streak')->default(0)->after('total_xp');
            $table->integer('longest_streak')->default(0)->after('current_streak');
            $table->integer('streak_freezes')->default(0)->after('longest_streak');
            $table->date('last_activity_date')->nullable()->after('streak_freezes');
            $table->integer('daily_goal_xp')->default(50)->after('last_activity_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'total_xp',
                'current_streak',
                'longest_streak',
                'streak_freezes',
                'last_activity_date',
                'daily_goal_xp',
            ]);
        });
    }
};
