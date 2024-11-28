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
        Schema::table('profile', function (Blueprint $table) {
            // Migrate existing fields to profile JSON
            $users = \App\Models\User::all();
            foreach ($users as $user) {
                $user->profile = [
                    'affiliated_entity' => $user->affiliated_entity,
                    'discord_username' => $user->discord_username,
                    'social_media_handles' => $user->social_media_handles,
                    'builder' => $user->builder,
                    'spo' => $user->spo,
                    'developer' => $user->developer,
                    'community' => $user->community,
                    'running_project' => $user->running_project,
                    'testnet_ticker' => $user->testnet_ticker,
                ];
                $user->save();
            }
        });

        //Drop old fields
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'affiliated_entity',
                'discord_username',
                'social_media_handles',
                'builder',
                'spo',
                'developer',
                'community',
                'running_project',
                'testnet_ticker',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('affiliated_entity')->nullable();
            $table->string('discord_username')->nullable();
            $table->string('social_media_handles')->nullable();
            $table->boolean('builder')->default(false);
            $table->boolean('spo')->default(false);
            $table->boolean('developer')->default(false);
            $table->boolean('community')->default(false);
            $table->string('running_project')->nullable();
            $table->string('testnet_ticker')->nullable();
        });

        // Reverse migration of data (optional, for rollback)
        $users = \App\Models\User::all();
        foreach ($users as $user) {
            if (is_array($user->profile)) {
                $user->affiliated_entity = $user->profile['affiliated_entity'] ?? null;
                $user->discord_username = $user->profile['discord_username'] ?? null;
                $user->social_media_handles = $user->profile['social_media_handles'] ?? null;
                $user->builder = $user->profile['builder'] ?? false;
                $user->spo = $user->profile['spo'] ?? false;
                $user->developer = $user->profile['developer'] ?? false;
                $user->community = $user->profile['community'] ?? false;
                $user->running_project = $user->profile['running_project'] ?? null;
                $user->testnet_ticker = $user->profile['testnet_ticker'] ?? null;
                $user->save();
            }
        }
    }
};
