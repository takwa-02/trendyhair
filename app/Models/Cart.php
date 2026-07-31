<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cart extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_amount',
        'total_amount',
        'coupon_code',
        'coupon_discount',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
    ];

    /**
     * Get the user that owns the cart.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the items in the cart.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Get the active cart for a user.
     */
    public static function getActiveCart($userId)
    {
        return static::where('user_id', $userId)->first();
    }

    /**
     * Create or get active cart for user.
     */
    public static function firstOrCreateActiveCart($userId)
    {
        return static::firstOrCreate(
            ['user_id' => $userId],
            [
                'subtotal' => 0,
                'total_amount' => 0,
            ]
        );
    }

    /**
     * Calculate cart totals.
     */
    public function calculateTotals()
    {
        $subtotal = 0;
        $discountAmount = 0;

        foreach ($this->items as $item) {
            $itemTotal = $item->quantity * ($item->discounted_price ?? $item->unit_price);
            $subtotal += $itemTotal;

            if ($item->discounted_price) {
                $originalTotal = $item->quantity * $item->unit_price;
                $discountAmount += ($originalTotal - $itemTotal);
            }
        }

        $this->subtotal = $subtotal;
        $this->discount_amount = $discountAmount;

        // $subtotal is already built from discounted_price above, so the item
        // discount is ALREADY excluded from it. Subtracting $discountAmount
        // here as well took it off twice and undercharged every discounted
        // cart. $discount_amount is retained purely as a display figure
        // ("you saved X"); only the coupon still has to come off the total.
        $this->total_amount = $subtotal - $this->coupon_discount + $this->tax_amount + $this->shipping_amount;

        return $this;
    }

    /**
     * Get total number of items in cart.
     */
    public function getTotalItemsAttribute()
    {
        return $this->items->sum('quantity');
    }

    /**
     * Check if cart is empty.
     */
    public function getIsEmptyAttribute()
    {
        return $this->items->isEmpty();
    }

    /**
     * Add item to cart.
     */
    public function addItem($productId, $quantity = 1, $options = [])
    {
        $product = Product::findOrFail($productId);

        // Check if item already exists in cart
        $existingItem = $this->items()
            ->where('product_id', $productId)
            ->first();

        if ($existingItem) {
            // Update quantity if item exists
            $existingItem->increment('quantity', $quantity);
            $existingItem->recalculateTotal();
        } else {
            // Create new cart item
            $cartItem = new CartItem([
                'product_id' => $productId,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'discounted_price' => $product->discounted_price,
            ]);

            $cartItem->recalculateTotal();
            $this->items()->save($cartItem);
        }

        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Remove item from cart.
     */
    public function removeItem($cartItemId)
    {
        $this->items()->where('id', $cartItemId)->delete();
        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Update item quantity.
     */
    public function updateItemQuantity($cartItemId, $quantity)
    {
        if ($quantity <= 0) {
            return $this->removeItem($cartItemId);
        }

        $item = $this->items()->findOrFail($cartItemId);
        $item->quantity = $quantity;
        $item->recalculateTotal();
        $item->save();

        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Clear all items from cart.
     */
    public function clear()
    {
        $this->items()->delete();
        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Apply coupon to cart.
     */
    public function applyCoupon($couponCode, $discountAmount)
    {
        $this->coupon_code = $couponCode;
        $this->coupon_discount = $discountAmount;
        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Remove coupon from cart.
     */
    public function removeCoupon()
    {
        $this->coupon_code = null;
        $this->coupon_discount = 0;
        $this->calculateTotals()->save();

        return $this;
    }

    /**
     * Check if product exists in cart.
     */
    public function hasProduct($productId)
    {
        return $this->items()->where('product_id', $productId)->exists();
    }

    /**
     * Get item by product ID.
     */
    public function getItemByProduct($productId)
    {
        return $this->items()->where('product_id', $productId)->first();
    }
}
