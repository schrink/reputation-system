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
        Schema::create('tv_items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('type', ['video', 'image', 'live_stream']);
            $table->string('source'); // YouTube URL, local path, etc.
            $table->string('thumbnail')->nullable();
            $table->integer('duration')->nullable(); // in seconds for videos
            $table->unsignedBigInteger('pre_roll_item_id')->nullable();
            $table->unsignedBigInteger('post_roll_item_id')->nullable();
            $table->json('metadata')->nullable(); // additional data
            $table->timestamps();

            $table->foreign('pre_roll_item_id')->references('id')->on('tv_items')->onDelete('set null');
            $table->foreign('post_roll_item_id')->references('id')->on('tv_items')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tv_items');
    }
};
