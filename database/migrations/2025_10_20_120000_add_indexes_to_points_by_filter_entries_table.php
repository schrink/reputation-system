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
        Schema::table('points_by_filter_entries', function (Blueprint $table) {
            // Optimizes HoF reads by category/date with ordering by points
            if (! $this->indexExists('points_by_filter_entries', 'pfe_cat_period_points')) {
                $table->index(['category_id', 'date_period', 'points'], 'pfe_cat_period_points');
            }

            // Optimizes HoF reads when summing per-activity points within a category/date
            if (! $this->indexExists('points_by_filter_entries', 'pfe_cat_period_act_points')) {
                $table->index(['category_id', 'date_period', 'activity_id', 'points'], 'pfe_cat_period_act_points');
            }

            // Fallback index when date filter is not applied, but category is
            if (! $this->indexExists('points_by_filter_entries', 'pfe_cat_points')) {
                $table->index(['category_id', 'points'], 'pfe_cat_points');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('points_by_filter_entries', function (Blueprint $table) {
            if ($this->indexExists('points_by_filter_entries', 'pfe_cat_period_points')) {
                $table->dropIndex('pfe_cat_period_points');
            }
            if ($this->indexExists('points_by_filter_entries', 'pfe_cat_period_act_points')) {
                $table->dropIndex('pfe_cat_period_act_points');
            }
            if ($this->indexExists('points_by_filter_entries', 'pfe_cat_points')) {
                $table->dropIndex('pfe_cat_points');
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $sm = $connection->getDoctrineSchemaManager();
        $indexes = $sm->listTableIndexes($table);
        return array_key_exists($indexName, $indexes);
    }
};


