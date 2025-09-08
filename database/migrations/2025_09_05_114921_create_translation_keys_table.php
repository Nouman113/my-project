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
        Schema::create('translation_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('translation_projects')->onDelete('cascade');
            $table->string('key'); // e.g., 'welcome.title', 'button.submit'
            $table->text('source_text'); // Original text in source language
            $table->text('context')->nullable(); // Context or description for translators
            $table->json('metadata')->nullable(); // Additional metadata (pluralization rules, etc.)
            $table->timestamps();
            
            $table->unique(['project_id', 'key']); // Ensure unique keys per project
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_keys');
    }
};
