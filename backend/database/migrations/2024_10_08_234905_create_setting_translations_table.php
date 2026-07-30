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
        Schema::create('setting_translations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();  // Foreign key to settings table
            $table->string('language')->index();
            $table->longText('value')->nullable();
            $table->string('extra')->nullable();

            $table->softDeletes();
            $table->timestamps();

            $table->unique(['setting_id', 'language']);  // Unique constraint for rate option and locale

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('setting_translations');
    }
};
