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
        Schema::table('documentations', function (Blueprint $table) {
            // Modify the enum field to remove 'editor' and keep only the other values
            $table->enum('role', ['guest', 'admin'])->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documentations', function (Blueprint $table) {
            // If you want to reverse the change, bring back the 'editor' option
            $table->enum('role', ['guest', 'user', 'editor', 'admin'])->change();
        });
    }
};
