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
        Schema::table('quest_step_completions', function (Blueprint $table) {
            $table->foreignId('quest_completion_id')->nullable()->after('quest_step_id')->constrained('quest_user_completions')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
            $table->dropForeign(['quest_completion_id']);
            $table->dropColumn('quest_completion_id');
        });
    }
};
