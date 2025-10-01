<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Add status column if it doesn't exist
        if (!Schema::hasColumn('tweets', 'status')) {
            Schema::table('tweets', function (Blueprint $table) {
                $table->string('status')->default('pending')->after('media');
            });
        }

        // Migrate is_valid to status only if is_valid column exists
        if (Schema::hasColumn('tweets', 'is_valid')) {
            DB::table('tweets')->where('is_valid', true)->update(['status' => 'finished']);
            DB::table('tweets')->where('is_valid', false)->update(['status' => 'pending']);
            DB::table('tweets')->whereNull('is_valid')->update(['status' => 'pending']);

            Schema::table('tweets', function (Blueprint $table) {
                $table->dropColumn('is_valid');
            });
        }
    }

    public function down(): void
    {
        // Add is_valid column if it doesn't exist
        if (!Schema::hasColumn('tweets', 'is_valid')) {
            Schema::table('tweets', function (Blueprint $table) {
                $table->boolean('is_valid')->default(false);
            });
        }
        
        // Optionally, migrate status back to is_valid (not perfect reverse) only if status column exists
        if (Schema::hasColumn('tweets', 'status')) {
            DB::table('tweets')->where('status', 'finished')->update(['is_valid' => true]);
            DB::table('tweets')->where('status', '!=', 'finished')->update(['is_valid' => false]);
            
            Schema::table('tweets', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }
    }
};

