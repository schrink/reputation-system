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
        Schema::create('quest_step_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_step_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->boolean('completed')->default(false);
            $table->json('proofs')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quest_step_completions');
    }
};
