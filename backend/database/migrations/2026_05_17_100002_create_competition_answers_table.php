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
        Schema::create('competition_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_question_id')
                ->constrained('competition_questions')
                ->cascadeOnDelete();

            $table->string('name');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->unsignedInteger('sort_by')->default(0);
            $table->boolean('is_correct')->default(false);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['competition_question_id', 'status', 'sort_by']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_answers');
    }
};
