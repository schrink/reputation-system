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
        Schema::table('users', function (Blueprint $table) {
            $table->string('affiliated_entity')->nullable();
            $table->string('discord_username')->nullable();
            $table->string('social_media_handles')->nullable();
            $table->boolean('builder')->default(false);
            $table->boolean('spo')->default(false);
            $table->boolean('developer')->default(false);
            $table->boolean('community')->default(false);
            $table->text('running_project')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('affiliated_entity');
            $table->dropColumn('discord_username');
            $table->dropColumn('social_media_handles');
            $table->dropColumn('builder');
            $table->dropColumn('spo');
            $table->dropColumn('developer');
            $table->dropColumn('community');
            $table->dropColumn('running_project');
        });
    }
};
