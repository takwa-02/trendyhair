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
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();

            // Cart reference
            $table->foreignId('cart_id')
                ->constrained('carts')
                ->onDelete('cascade');

            // Product reference
            $table->foreignId('product_id')
                ->constrained('products')
                ->onDelete('cascade');

            // Quantity and pricing
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discounted_price', 12, 2)->nullable();
            $table->decimal('total_price', 12, 2);

            // Timestamps
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
