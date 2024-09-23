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
        Schema::create('quest_activity_quest', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quest_activity_id')->constrained();
            $table->foreignId('quest_id')->constrained();
            $table->integer('weight')->default(0);
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quest_activity_quest');
    }
};
