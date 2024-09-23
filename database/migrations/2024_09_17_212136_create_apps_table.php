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
        Schema::create('apps', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('category_id')->constrained('app_categories')->onDelete('cascade'); // Foreign key to app categories
            $table->string('tags')->nullable();
            $table->string('ui_url')->nullable();
            $table->string('github_repo')->nullable();
            $table->boolean('apex_join')->default(false);
            $table->boolean('apex_nexus')->default(false);
            $table->text('text_tutorial')->nullable();
            $table->boolean('child_friendly')->default(false);
            $table->boolean('gambling')->default(false);
            $table->boolean('explicit_language')->default(false);
            $table->boolean('explicit_visuals')->default(false);
            $table->string('version_number')->nullable();
            $table->json('contracts')->nullable();
            $table->text('feature_list')->nullable();
            $table->date('release_date')->nullable();
            $table->boolean('available_now')->default(false);
            $table->boolean('create_version_announcement')->default(false);
            $table->text('version_announcement_text')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apps');
    }
};
