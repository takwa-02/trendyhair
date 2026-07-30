<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competition_attempt_answers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_attempt_id')
                ->constrained('competition_attempts')
                ->cascadeOnDelete();

            $table->foreignId('competition_question_id')
                ->constrained('competition_questions')
                ->cascadeOnDelete();

            $table->foreignId('competition_answer_id')
                ->constrained('competition_answers')
                ->cascadeOnDelete();

            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('time_spent_seconds')->nullable();

            $table->timestamps();

            $table->unique(['competition_attempt_id', 'competition_question_id'], 'attempt_question_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_attempt_answers');
    }
};
