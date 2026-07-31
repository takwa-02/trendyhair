<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Repositories\Eloquents\OrderEloquent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Regression tests for cart/order pricing.
 *
 * These previously documented a double-discount defect: `subtotal` was built
 * from the already-discounted price and then had `discount_amount` subtracted
 * from it a second time. They now assert the corrected arithmetic.
 */
class CartPricingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `subtotal` is net of the item discount, so the total must equal it —
     * the discount must not come off twice.
     */
    public function test_cart_total_applies_the_item_discount_exactly_once(): void
    {
        $product = Product::query()->create([
            'price' => 100,
            'discounted_price' => 80,
            'quantity' => 10,
            'is_active' => true,
        ]);

        $cart = Cart::query()->create(['user_id' => User::query()->create([
            'name' => 'B', 'phone' => '96512', 'is_active' => true, 'is_verify' => true,
        ])->id]);

        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'discounted_price' => 80,
            'total_price' => 80,
        ]);

        $cart->load('items.product');
        $cart->calculateTotals();

        // subtotal already reflects the discount...
        $this->assertSame(80.0, (float) $cart->subtotal);

        // ...and discount_amount survives as a display-only "you saved" figure.
        $this->assertSame(20.0, (float) $cart->discount_amount);

        // The total is the discounted price, not the discount taken twice.
        $this->assertSame(80.0, (float) $cart->total_amount, 'discount must be applied once');
    }

    /**
     * The corrected arithmetic reaches the order the customer is charged.
     */
    public function test_order_charges_the_discounted_price(): void
    {
        $user = User::query()->create([
            'name' => 'B', 'phone' => '96513', 'wallet' => 0, 'is_active' => true, 'is_verify' => true,
        ]);
        $governorate = Governorate::query()->create(['is_active' => true]);
        $city = City::query()->create([
            'governorate_id' => $governorate->id, 'delivery_cost' => 0, 'is_active' => true,
        ]);

        $product = Product::query()->create([
            'price' => 100, 'discounted_price' => 80, 'quantity' => 10, 'is_active' => true,
        ]);
        foreach (['ar', 'en'] as $language) {
            $product->translations()->create(['language' => $language, 'name' => 'P']);
        }

        $cart = Cart::query()->create(['user_id' => $user->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 100,
            'discounted_price' => 80,
            'total_price' => 80,
        ]);
        $cart->load('items.product');
        $cart->calculateTotals();
        $cart->save();

        $this->actingAs($user, 'api');

        app(OrderEloquent::class)->store(new Request([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
        ]));

        $order = Order::query()->latest('id')->first();

        // Customer pays 80 — the discounted price, charged once.
        $this->assertSame(80.0, (float) $order->total, 'order charges the discounted price');
    }
}
