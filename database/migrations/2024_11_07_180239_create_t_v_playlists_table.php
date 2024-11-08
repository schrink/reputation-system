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
        Schema::create('tv_playlists', function (Blueprint $table) {
              $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_personalized')->default(false);
            $table->unsignedBigInteger('pre_roll_item_id')->nullable();
            $table->unsignedBigInteger('post_roll_item_id')->nullable();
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
        Schema::dropIfExists('tv_playlists');
    }
};
