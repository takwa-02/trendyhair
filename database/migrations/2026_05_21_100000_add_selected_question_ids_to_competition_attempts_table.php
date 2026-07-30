<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('competition_attempts') && ! Schema::hasColumn('competition_attempts', 'selected_question_ids')) {
            Schema::table('competition_attempts', function (Blueprint $table) {
                $table->json('selected_question_ids')->nullable()->after('wallet_credited');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('competition_attempts', 'selected_question_ids')) {
            Schema::table('competition_attempts', function (Blueprint $table) {
                $table->dropColumn('selected_question_ids');
            });
        }
    }
};
