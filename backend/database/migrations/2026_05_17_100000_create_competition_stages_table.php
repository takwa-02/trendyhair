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
        Schema::create('competition_stages', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->enum('status', ['draft', 'ready', 'active', 'inactive'])->default('draft');
            $table->unsignedInteger('question_time')->default(60)->comment('Seconds allowed per question');
            $table->decimal('prize', 12, 3)->default(0);
            $table->unsignedInteger('stage_number_of_questions')->nullable()->comment('How many active questions to use; null = all');
            $table->unsignedInteger('sort_by')->default(0);

            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'sort_by']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competition_stages');
    }
};
