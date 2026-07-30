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
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'type')) {
                $table->string('type')->nullable()->after('position')->index();
            }

            if (!Schema::hasColumn('categories', 'shopify_collection_id')) {
                $table->unsignedBigInteger('shopify_collection_id')->nullable()->unique()->after('type');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'type')) {
                $table->string('type')->nullable()->after('category_id')->index();
            }

            if (!Schema::hasColumn('products', 'shopify_product_id')) {
                $table->unsignedBigInteger('shopify_product_id')->nullable()->unique()->after('type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'shopify_product_id')) {
                $table->dropUnique(['shopify_product_id']);
                $table->dropColumn('shopify_product_id');
            }

            if (Schema::hasColumn('products', 'type')) {
                $table->dropColumn('type');
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'shopify_collection_id')) {
                $table->dropUnique(['shopify_collection_id']);
                $table->dropColumn('shopify_collection_id');
            }

            if (Schema::hasColumn('categories', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

