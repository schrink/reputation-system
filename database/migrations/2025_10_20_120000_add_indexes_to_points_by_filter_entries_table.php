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
        // Use MySQL information_schema to check for index existence
        if (! $this->indexExists('pfe_cat_period_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->index(['category_id', 'date_period', 'points'], 'pfe_cat_period_points');
            });
        }

        if (! $this->indexExists('pfe_cat_period_act_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->index(['category_id', 'date_period', 'activity_id', 'points'], 'pfe_cat_period_act_points');
            });
        }

        if (! $this->indexExists('pfe_cat_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->index(['category_id', 'points'], 'pfe_cat_points');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->indexExists('pfe_cat_period_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->dropIndex('pfe_cat_period_points');
            });
        }
        if ($this->indexExists('pfe_cat_period_act_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->dropIndex('pfe_cat_period_act_points');
            });
        }
        if ($this->indexExists('pfe_cat_points')) {
            Schema::table('points_by_filter_entries', function (Blueprint $table) {
                $table->dropIndex('pfe_cat_points');
            });
        }
    }

    private function indexExists(string $indexName): bool
    {
        $database = DB::getDatabaseName();
        $count = DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $database)
            ->where('TABLE_NAME', 'points_by_filter_entries')
            ->where('INDEX_NAME', $indexName)
            ->count();
        return $count > 0;
    }
};


