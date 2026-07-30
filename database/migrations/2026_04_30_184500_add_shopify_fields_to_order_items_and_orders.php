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
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'shopify_product_id')) {
                $table->unsignedBigInteger('shopify_product_id')->nullable()->after('product_id')->index();
            }
            if (!Schema::hasColumn('order_items', 'shopify_variant_id')) {
                $table->unsignedBigInteger('shopify_variant_id')->nullable()->after('shopify_product_id');
            }
            if (!Schema::hasColumn('order_items', 'shopify_inventory_item_id')) {
                $table->unsignedBigInteger('shopify_inventory_item_id')->nullable()->after('shopify_variant_id');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'inventory_synced_at')) {
                $table->timestamp('inventory_synced_at')->nullable()->after('payment_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'shopify_inventory_item_id')) {
                $table->dropColumn('shopify_inventory_item_id');
            }
            if (Schema::hasColumn('order_items', 'shopify_variant_id')) {
                $table->dropColumn('shopify_variant_id');
            }
            if (Schema::hasColumn('order_items', 'shopify_product_id')) {
                $table->dropColumn('shopify_product_id');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'inventory_synced_at')) {
                $table->dropColumn('inventory_synced_at');
            }
        });
    }
};
