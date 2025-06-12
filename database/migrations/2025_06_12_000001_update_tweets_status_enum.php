<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tweets', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('media');
        });

        // Migrate is_valid to status
        DB::table('tweets')->where('is_valid', true)->update(['status' => 'finished']);
        DB::table('tweets')->where('is_valid', false)->update(['status' => 'pending']);
        DB::table('tweets')->whereNull('is_valid')->update(['status' => 'pending']);

        Schema::table('tweets', function (Blueprint $table) {
            $table->dropColumn('is_valid');
        });
    }

    public function down(): void
    {
        Schema::table('tweets', function (Blueprint $table) {
            $table->boolean('is_valid')->default(false);
        });
        // Optionally, migrate status back to is_valid (not perfect reverse)
        DB::table('tweets')->where('status', 'finished')->update(['is_valid' => true]);
        DB::table('tweets')->where('status', '!=', 'finished')->update(['is_valid' => false]);
        Schema::table('tweets', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};

