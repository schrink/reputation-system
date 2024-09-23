<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('service_type_id')->constrained('service_types')->onDelete('cascade'); // Foreign key to service types
            $table->text('description')->nullable();
            $table->json('contract_addresses')->nullable();
            $table->json('api_reference')->nullable();
            $table->string('service_repository_url')->nullable();
            $table->string('abi_json_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
