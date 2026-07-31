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
 * Characterisation tests for the "spend wallet at checkout" path.
 *
 * These document CURRENT behaviour, including the defects. They are written to
 * prove the exploit exists, not to assert desired behaviour.
 */
class WalletSpendTest extends TestCase
{
    use RefreshDatabase;

    private function seedCheckout(float $wallet, float $unitPrice = 100, int $qty = 1): array
    {
        $user = User::query()->create([
            'name' => 'Buyer',
            'phone' => '9651' . random_int(100000, 999999),
            'wallet' => $wallet,
            'is_active' => true,
            'is_verify' => true,
        ]);

        $governorate = Governorate::query()->create(['is_active' => true]);
        $city = City::query()->create([
            'governorate_id' => $governorate->id,
            'delivery_cost' => 0,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'price' => $unitPrice,
            'quantity' => 100,
            'is_active' => true,
        ]);
        // Required: OrderEloquent::store() dereferences translation()->name with
        // no null guard, so a product without one 500s the whole checkout.
        foreach (['ar', 'en'] as $language) {
            $product->translations()->create(['language' => $language, 'name' => 'Test Product']);
        }

        $cart = Cart::query()->create(['user_id' => $user->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'total_price' => $unitPrice * $qty,
        ]);
        $cart->load('items.product');
        $cart->calculateTotals();
        $cart->save();

        $this->actingAs($user, 'api');

        return [$user, $governorate, $city];
    }

    private function placeOrder(array $payload): void
    {
        app(OrderEloquent::class)->store(new Request($payload));
    }

    /**
     * THE EXPLOIT: use_wallet=true with wallet_amount=0 discounts the order
     * total by the full wallet balance while never debiting the wallet.
     */
    public function test_use_wallet_with_zero_wallet_amount_discounts_without_debiting(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 0,      // client simply omits/zeroes this
        ]);

        $order = Order::query()->latest('id')->first();

        // Server discounted the order by the full wallet balance...
        $this->assertSame(60.0, (float) $order->total, 'order total should be 100 - 40 wallet');

        // ...but the wallet was never debited.
        $this->assertSame(40.0, (float) $user->fresh()->wallet, 'wallet was NOT debited — free discount');

        // And the order records the client-supplied amount, not the applied one.
        $this->assertSame(0.0, (float) $order->wallet_amount);
    }

    /**
     * Repeating the above drains nothing, so the same balance discounts every
     * order — unbounded value extraction from a fixed balance.
     */
    public function test_exploit_is_repeatable_across_orders(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        for ($i = 0; $i < 3; $i++) {
            $cart = Cart::query()->create(['user_id' => $user->id]);
            CartItem::query()->create([
                'cart_id' => $cart->id,
                'product_id' => Product::query()->first()->id,
                'quantity' => 1,
                'unit_price' => 100,
                'total_price' => 100,
            ]);
            $cart->load('items.product');
            $cart->calculateTotals();
            $cart->save();

            $this->placeOrder([
                'governorate_id' => $governorate->id,
                'city_id' => $city->id,
                'payment_type' => 'cash',
                'use_wallet' => true,
                'wallet_amount' => 0,
            ]);
        }

        $this->assertSame(40.0, (float) $user->fresh()->wallet, 'balance never drops');
        $this->assertSame(3, Order::query()->count());
        $this->assertSame(
            [60.0, 60.0, 60.0],
            Order::query()->pluck('total')->map(fn ($t) => (float) $t)->all(),
            'every order discounted by the same 40'
        );
    }

    /**
     * The honest path, for contrast: sending a truthful wallet_amount does
     * debit the wallet.
     */
    public function test_honest_wallet_amount_does_debit(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 40,
        ]);

        $this->assertSame(60.0, (float) Order::query()->latest('id')->first()->total);
        $this->assertSame(0.0, (float) $user->fresh()->wallet);
    }
}
