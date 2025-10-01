<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRevokedFieldsToQuestTables extends Migration
{
    public function up()
    {
        Schema::table('quest_user_completions', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason')->nullable();
            $table->boolean('revoked_by_admin')->default(false);
        });

        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason')->nullable();
            $table->boolean('revoked_by_admin')->default(false);
        });
    }

    public function down()
    {
        Schema::table('quest_user_completions', function (Blueprint $table) {
            $table->dropColumn(['revoked_at', 'revoked_reason', 'revoked_by_admin']);
        });

        Schema::table('quest_activity_logs', function (Blueprint $table) {
            $table->dropColumn(['revoked_at', 'revoked_reason', 'revoked_by_admin']);
        });
    }
}