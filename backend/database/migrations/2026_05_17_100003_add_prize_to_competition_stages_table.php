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
        if (Schema::hasTable('competition_stages') && ! Schema::hasColumn('competition_stages', 'prize')) {
            Schema::table('competition_stages', function (Blueprint $table) {
                $table->decimal('prize', 12, 3)->default(0)->after('question_time');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('competition_stages', 'prize')) {
            Schema::table('competition_stages', function (Blueprint $table) {
                $table->dropColumn('prize');
            });
        }
    }
};
