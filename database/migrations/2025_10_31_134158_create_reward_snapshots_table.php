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
        Schema::create('reward_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->decimal('total_score', 8, 4)->default(0);
            $table->integer('october_points')->default(0)->comment('Points for October 2025');
            $table->integer('alltime_points')->default(0)->comment('All-time total points');
            $table->integer('telegram_miniapp_points')->default(0)->comment('Telegram Mini App points');
            $table->integer('reward_4000_threshold')->default(0)->comment('Reward for reaching 4000 pts: 65 cAP3X');
            $table->integer('reward_october_rank')->default(0)->comment('Reward based on October ranking');
            $table->integer('reward_alltime_rank')->default(0)->comment('Reward based on All-Time ranking');
            $table->integer('reward_telegram_rank')->default(0)->comment('Reward based on Telegram Mini App ranking');
            $table->integer('total_reward_capex')->default(0)->comment('Total cAP3X reward amount');
            $table->string('cardano_wallet')->nullable()->comment('Cardano wallet address from social_accounts');
            $table->integer('october_rank')->nullable()->comment('Rank in October leaderboard');
            $table->integer('alltime_rank')->nullable()->comment('Rank in All-Time leaderboard');
            $table->integer('telegram_rank')->nullable()->comment('Rank in Telegram Mini App leaderboard');
            $table->timestamp('snapshot_at')->useCurrent();
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('snapshot_at');
            $table->index('user_id');
            $table->index('total_reward_capex');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_snapshots');
    }
};
