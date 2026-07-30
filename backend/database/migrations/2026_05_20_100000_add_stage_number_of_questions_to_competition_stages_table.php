<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('competition_stages') && ! Schema::hasColumn('competition_stages', 'stage_number_of_questions')) {
            Schema::table('competition_stages', function (Blueprint $table) {
                $table->unsignedInteger('stage_number_of_questions')->nullable()->after('prize');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('competition_stages', 'stage_number_of_questions')) {
            Schema::table('competition_stages', function (Blueprint $table) {
                $table->dropColumn('stage_number_of_questions');
            });
        }
    }
};
