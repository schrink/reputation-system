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
        // Add 'quiz' option to validation_type enum
        DB::statement("ALTER TABLE quest_steps MODIFY COLUMN validation_type ENUM('manual', 'script', 'quiz') DEFAULT 'manual'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'quiz' option from validation_type enum
        DB::statement("ALTER TABLE quest_steps MODIFY COLUMN validation_type ENUM('manual', 'script') DEFAULT 'manual'");
    }
};
