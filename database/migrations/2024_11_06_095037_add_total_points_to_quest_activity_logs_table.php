<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->unsignedInteger('total_points')->default(0)->after('points');
        });
    }

    public function down()
    {
        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->dropColumn('total_points');
        });
    }
};
