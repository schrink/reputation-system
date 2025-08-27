<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_streak_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('event_type', 32); // increment, reset, noop_same_day, cron_reset, claim
            $table->unsignedInteger('previous_streak')->nullable();
            $table->unsignedInteger('new_streak')->nullable();
            $table->date('previous_last_login_date')->nullable();
            $table->date('new_last_login_date')->nullable();
            $table->string('reason', 255)->nullable();
            $table->string('app_timezone', 64)->nullable();
            $table->integer('client_timezone_offset_minutes')->nullable();
            $table->date('client_local_date')->nullable();
            $table->string('source', 32)->nullable(); // listener, command, controller
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_streak_events');
    }
};


