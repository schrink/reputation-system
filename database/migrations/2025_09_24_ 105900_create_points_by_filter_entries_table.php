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
        Schema::create('points_by_filter_entries', function (Blueprint $table) {
            $table->id();

            // filters
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('category_id')->nullable()->default(NULL); // 1=citizen, 2=mason, 3=sentinel, 4=senator, NULL=all categories. No foreign key constraint, since it is not guaranteed to reference another table and can be NULL.
            $table->integer('activity_id')->nullable()->default(NULL); // NULL if for activities, if tied to an activity there will be an id
            $table->string('date_period')->nullable()->default(NULL); // NULL if for alltime, otherwise time such as is '2025-09', '2025-10' is applied.

            $table->integer('points')->default(0); // total points for this user/category/activity/period combination
            $table->integer('last_logged_total_points')->nullable(); // If NULL, means filters are applied. This is only relevant when this entry is alltime, category_id is NULL, and activity_type is NULL (effectively alltime leaderdboard with no filters).
            
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

            // Unique constraint to prevent duplicate entries for same user/category/activity/period combination
            $table->unique(['user_id', 'category_id', 'activity_id', 'date_period'], 'points_by_filter_entries_unique');
            
            // Performance indexes
            /* $table->index(['category_id', 'activity_id', 'date_period', 'points'], 'points_by_filter_entries_query_index');
            $table->index('user_id', 'points_by_filter_entries_user_index'); */
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('points_by_filter_entries');
    }
};
