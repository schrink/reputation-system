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
        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->timestamp('locally_stored_at')->nullable()->after('sent_to_api_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->dropColumn('locally_stored_at');
        });
    }
};
