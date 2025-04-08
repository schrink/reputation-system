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
        Schema::table('quests', function (Blueprint $table) {
            $table->foreignId('quest_type_id')->nullable()->constrained('quest_types')->nullOnDelete();
            $table->string('badge_name')->nullable();
            $table->text('badge_description')->nullable();
            $table->json('badge_benefits')->nullable();
            $table->boolean('is_team_quest')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quests', function (Blueprint $table) {
            $table->dropForeign(['quest_type_id']);
            $table->dropColumn('quest_type_id');
            $table->dropColumn('badge_name');
            $table->dropColumn('badge_description');
            $table->dropColumn('badge_benefits');
            $table->dropColumn('is_team_quest');
        });
    }
};
