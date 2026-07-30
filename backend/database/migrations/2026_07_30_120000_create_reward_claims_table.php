<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_claims', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('level');
            $table->decimal('amount', 10, 2);

            $table->timestamps();

            // The unique index is the actual protection against replay: two
            // concurrent claims cannot both insert, so the second fails at the
            // database rather than double-crediting the wallet.
            $table->unique(['user_id', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_claims');
    }
};
