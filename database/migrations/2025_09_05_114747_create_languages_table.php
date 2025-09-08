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
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // e.g., 'en', 'es', 'fr'
            $table->string('name'); // e.g., 'English', 'Spanish', 'French'
            $table->string('native_name')->nullable(); // e.g., 'English', 'Español', 'Français'
            $table->boolean('is_active')->default(true);
            $table->boolean('is_rtl')->default(false); // Right-to-left languages
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
