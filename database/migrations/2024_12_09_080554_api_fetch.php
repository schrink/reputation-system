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
        Schema::create('api_fetch', function (Blueprint $table) {
            $table->id();
            $table->string('operation');
            $table->string('network')->nullable();
            $table->string('actor_id')->nullable();
            $table->string('dataset_id')->nullable();
            $table->json('data')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_fetch');
    }
};
