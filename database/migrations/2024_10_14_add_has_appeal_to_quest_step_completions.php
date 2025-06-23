<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
            if (!Schema::hasColumn('quest_step_completions', 'has_appeal')) {
                $table->boolean('has_appeal')->default(false)->after('status');
            }
        });
    }

    public function down()
    {
        Schema::table('quest_step_completions', function (Blueprint $table) {
            if (Schema::hasColumn('quest_step_completions', 'has_appeal')) {
                $table->dropColumn('has_appeal');
            }
        });
    }
}; 