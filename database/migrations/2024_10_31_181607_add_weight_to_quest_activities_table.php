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
        Schema::table('quest_activities', function (Blueprint $table) {
            $table->decimal('weight', 3, 2)->default(1.00)->after('identifier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_activities', function (Blueprint $table) {
            $table->dropColumn('weight');
        });
    }
};
