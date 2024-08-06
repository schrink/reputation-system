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
         Schema::create('bridge_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('sender_address');
            $table->string('receiver_addresses');
            $table->decimal('amount', 32, 18); // Use a decimal with precision for cryptocurrency amounts
            $table->string('origin_chain');
            $table->string('destination_chain');
            $table->string('source_tx_hash')->unique()->index();
            $table->string('destination_tx_hash')->nullable();
            $table->string('status');
            $table->timestamps(); // Includes created_at and updated_at
            $table->timestamp('finished_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bridge_transactions');
    }
};
