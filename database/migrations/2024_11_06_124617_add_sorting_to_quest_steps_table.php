<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quest_steps', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('id');
        });

        DB::statement('UPDATE quest_steps SET sort_order = id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_steps', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
