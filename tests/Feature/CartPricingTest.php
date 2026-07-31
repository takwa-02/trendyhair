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
 * Characterisation tests for cart/order pricing. These document CURRENT
 * behaviour including the double-discount defect.
 */
class CartPricingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cart::calculateTotals() builds `subtotal` from the ALREADY discounted
     * price, then subtracts `discount_amount` from it again.
     */
    public function test_cart_total_double_subtracts_the_item_discount(): void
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
        $this->assertSame(20.0, (float) $cart->discount_amount);

        // ...but total subtracts the 20 a second time. Correct value is 80.
        $this->assertSame(60.0, (float) $cart->total_amount, 'the 20 discount is applied twice');
    }

    /**
     * The same double-subtraction reaches the order the customer is charged.
     */
    public function test_order_total_undercharges_for_discounted_items(): void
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

        // Customer should pay 80 (the discounted price). They are charged 60.
        $this->assertSame(60.0, (float) $order->total, 'order undercharges by the discount amount');
    }
}
