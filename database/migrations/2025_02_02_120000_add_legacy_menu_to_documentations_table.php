<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * When true: doc appears in legacy docs menu (old frontend).
     * When false: doc is only available via new developer portal API.
     */
    public function up(): void
    {
        Schema::table('documentations', function (Blueprint $table) {
            $table->boolean('legacy_menu')->default(true)->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documentations', function (Blueprint $table) {
            $table->dropColumn('legacy_menu');
        });
    }
};
