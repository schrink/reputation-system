<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quest_user_completions', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->after('completed');
            $table->json('scores')->nullable()->after('completed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_user_completions', function (Blueprint $table) {
            $table->dropColumn('completed_at');
            $table->dropColumn('scores');
        });
    }
};
