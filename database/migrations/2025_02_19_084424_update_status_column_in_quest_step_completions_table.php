<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
           DB::statement("ALTER TABLE quest_step_completions MODIFY COLUMN status ENUM('not_started', 'completed', 'rejected', 'pending', 'locked', 'autopending') NOT NULL DEFAULT 'not_started'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
            DB::statement("ALTER TABLE quest_step_completions MODIFY COLUMN status ENUM('not_started', 'completed', 'rejected', 'pending') NOT NULL DEFAULT 'not_started'");
        });
    }
};
