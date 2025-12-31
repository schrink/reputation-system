<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_network')->default('testnet')->after('wallet_address');
        });

        // Mark existing users with profile_address as testnet
        DB::table('users')
            ->whereNotNull('profile')
            ->whereRaw("JSON_EXTRACT(profile, '$.profile_address') IS NOT NULL")
            ->whereRaw("JSON_EXTRACT(profile, '$.profile_address') != 'pending'")
            ->whereRaw("JSON_EXTRACT(profile, '$.profile_address') != ''")
            ->update(['identity_network' => 'testnet']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('identity_network');
        });
    }
};
