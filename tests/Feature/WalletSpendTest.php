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
 * Regression tests for the "spend wallet at checkout" path.
 *
 * These previously proved an exploit: the discount was computed from the real
 * balance while the debit was gated on the client's `wallet_amount`, so
 * sending 0 bought a free discount on every order. They now assert the server
 * ignores the client's figure entirely.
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
     * The former exploit: use_wallet=true with wallet_amount=0 took the full
     * balance off the total but never debited it. Discount and debit now come
     * from one figure, so zero means zero on both sides — no free discount.
     */
    public function test_zero_wallet_amount_gives_no_discount_and_no_debit(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 0,
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertSame(100.0, (float) $order->total, 'no discount without a debit');
        $this->assertSame(40.0, (float) $user->fresh()->wallet, 'balance untouched');
        $this->assertSame(0.0, (float) $order->wallet_amount);
    }

    /**
     * The cart lets a user redeem part of their balance. That must still work:
     * the client's amount is honoured as a CAP, and debited in full.
     */
    public function test_partial_redemption_is_honoured_and_debited(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 15,
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertSame(85.0, (float) $order->total, '100 - 15 redeemed');
        $this->assertSame(25.0, (float) $user->fresh()->wallet, '40 - 15 debited');
        $this->assertSame(15.0, (float) $order->wallet_amount);
    }

    /**
     * A client asking for more than it has is clamped to the real balance —
     * the amount can only ever be reduced by client input, never inflated.
     */
    public function test_inflated_wallet_amount_is_clamped_to_the_real_balance(): void
    {
        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 9999,
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertSame(60.0, (float) $order->total, 'clamped to the 40 available');
        $this->assertSame(0.0, (float) $user->fresh()->wallet);
        $this->assertSame(40.0, (float) $order->wallet_amount);
    }

    /**
     * With no cap configured (the default) the whole balance is redeemable —
     * behaviour is unchanged for anyone who does not opt in.
     */
    public function test_no_cap_by_default(): void
    {
        $this->assertNull(config('rewards.max_wallet_redemption_per_order'));

        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 40,
        ]);

        $this->assertSame(60.0, (float) Order::query()->latest('id')->first()->total);
    }

    /**
     * With the cap set, redemption is limited per order even if the client
     * asks for more and the balance would cover it.
     */
    public function test_per_order_cap_is_enforced_when_configured(): void
    {
        config()->set('rewards.max_wallet_redemption_per_order', 5);

        [$user, $governorate, $city] = $this->seedCheckout(wallet: 40, unitPrice: 100);

        $this->placeOrder([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 40,   // asks for 40, capped to 5
        ]);

        $order = Order::query()->latest('id')->first();

        $this->assertSame(95.0, (float) $order->total, 'only 5 may be redeemed');
        $this->assertSame(5.0, (float) $order->wallet_amount);
        $this->assertSame(35.0, (float) $user->fresh()->wallet, 'only 5 debited');
    }

    /**
     * The balance is finite: once spent, later orders get no discount.
     */
    public function test_wallet_cannot_be_reused_across_orders(): void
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

            // Each order asks for the whole 40; only the first one has it.
            $this->placeOrder([
                'governorate_id' => $governorate->id,
                'city_id' => $city->id,
                'payment_type' => 'cash',
                'use_wallet' => true,
                'wallet_amount' => 40,
            ]);
        }

        $this->assertSame(0.0, (float) $user->fresh()->wallet, 'balance is spent, once');
        $this->assertSame(3, Order::query()->count());
        $this->assertSame(
            [60.0, 100.0, 100.0],
            Order::query()->orderBy('id')->pluck('total')->map(fn ($t) => (float) $t)->all(),
            'only the first order gets the 40; the rest pay full price'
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
