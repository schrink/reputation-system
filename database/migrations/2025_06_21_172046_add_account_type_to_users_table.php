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
            $table->enum('account_type', ['wallet', 'social', 'incomplete'])
                  ->default('incomplete')
                  ->after('profile')
                  ->index(); // Add index for fast queries
        });

        // Populate existing users with correct account_type
        // This mimics the logic from User::getAccountType() method
        DB::statement("
            UPDATE users 
            SET account_type = CASE 
                WHEN wallet_address IS NOT NULL AND wallet_address != '' THEN 'wallet'
                WHEN email IS NOT NULL AND email != '' 
                     AND (wallet_address IS NULL OR wallet_address = '') 
                     AND (JSON_EXTRACT(profile, '$.auth_method') = 'social'
                          OR email LIKE 'social-%') THEN 'social'
                ELSE 'incomplete'
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_type']);
            $table->dropColumn('account_type');
        });
    }
};
