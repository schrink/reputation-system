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
        Schema::create('tweets', function (Blueprint $table) {
            $table->id();
            $table->string('tweet_id')->unique();
            $table->string('twitter_user_id')->nullable();
            $table->string('author_id')->nullable();
            $table->string('conversation_id')->nullable();
            $table->text('content')->nullable();
            $table->timestamp('tweeted_at')->nullable();
            $table->json('media')->nullable();  // Store media as JSON
            $table->boolean('is_valid')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tweets');
    }
};
