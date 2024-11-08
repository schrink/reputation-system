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
        Schema::create('quest_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('quest_id')->constrained()->onDelete('cascade');
            $table->foreignId('activity_id')->constrained('quest_activities')->onDelete('cascade');
            $table->foreignId('reputation_score_category_id')->constrained()->onDelete('cascade');
            $table->decimal('weight', 3, 2); // max 0-1 with two decimal places
            $table->unsignedInteger('points'); // no decimals
            $table->decimal('score', 16, 8)->nullable(); // high precision for calculated score
            $table->decimal('weighted_score', 16, 8)->nullable(); // high precision for weighted score
            $table->timestamp('sent_to_api_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quest_activity_logs');
    }
};
