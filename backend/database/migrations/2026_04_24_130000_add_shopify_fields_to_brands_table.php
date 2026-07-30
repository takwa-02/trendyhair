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
        Schema::table('brands', function (Blueprint $table) {
            if (!Schema::hasColumn('brands', 'type')) {
                $table->string('type')->nullable()->after('position')->index();
            }

            if (!Schema::hasColumn('brands', 'shopify_vendor')) {
                $table->string('shopify_vendor')->nullable()->unique()->after('type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (Schema::hasColumn('brands', 'shopify_vendor')) {
                $table->dropUnique(['shopify_vendor']);
                $table->dropColumn('shopify_vendor');
            }

            if (Schema::hasColumn('brands', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

