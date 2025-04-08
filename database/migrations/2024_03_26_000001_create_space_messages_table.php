<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('space_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users');
            $table->foreignId('receiver_id')->nullable()->constrained('users');
            $table->text('original_content');
            $table->text('translated_content');
            $table->enum('type', ['direct', 'broadcast', 'system', 'achievement', 'hal8']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('space_messages');
    }
}; 