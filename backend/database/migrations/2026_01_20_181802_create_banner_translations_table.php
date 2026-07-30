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
        Schema::create('banner_translations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('banner_id')->constrained()->cascadeOnDelete();
            $table->string('language')->index();
            $table->string('title')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['banner_id', 'language']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banner_translations');
    }
};
