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
            $table->enum('status', ['not_started', 'completed', 'rejected', 'pending'])->default('not_started')->after('user_id');
            $table->timestamp('locked_at')->nullable()->after('status');
            $table->dropColumn('completed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
            $table->dropColumn('status');
            $table->dropColumn('locked_at');
            $table->boolean('completed')->default(false)->after('user_id');
        });
    }
};
