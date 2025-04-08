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
        DB::statement("ALTER TABLE `space_messages` CHANGE `type` `type` ENUM('direct', 'broadcast', 'system', 'achievement', 'hal8') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `space_messages` CHANGE `type` `type` ENUM('direct', 'broadcast', 'system', 'achievement') NOT NULL");
    }
};
