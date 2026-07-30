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
        Schema::create('competition_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_stage_id')
                ->constrained('competition_stages')
                ->cascadeOnDelete();

            $table->string('name');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedInteger('sort_by')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['competition_stage_id', 'status', 'sort_by']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_questions');
    }
};
