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
        Schema::create('tv_playlist_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('playlist_id');
            $table->unsignedBigInteger('tv_item_id');
            $table->integer('order')->default(0); // order within the playlist
            $table->timestamps();

          //  $table->foreign('playlist_id')->references('id')->on('tv_playlists')->onDelete('cascade');
           // $table->foreign('tv_item_id')->references('id')->on('tv_items')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tv_playlist_items');
    }
};
