<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cart_id',
        'product_id',
        'quantity',
        'unit_price',
        'discounted_price',
        'total_price',
        'selected_color',
        'selected_size',
        'selected_variant',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    /**
     * Automatically calculate total price before saving.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($cartItem) {
            $cartItem->recalculateTotal();
        });
    }

    /**
     * Get the cart that owns this item.
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Get the product for this item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Recalculate total price for this item.
     */
    public function recalculateTotal()
    {
        $price = $this->discounted_price ?? $this->unit_price;
        $this->total_price = $price * $this->quantity;

        return $this;
    }

    /**
     * Get the current price (discounted if available).
     */
    public function getCurrentPriceAttribute()
    {
        return $this->discounted_price ?? $this->unit_price;
    }

    /**
     * Get the discount amount for this item.
     */
    public function getDiscountAmountAttribute()
    {
        if ($this->discounted_price) {
            return ($this->unit_price - $this->discounted_price) * $this->quantity;
        }

        return 0;
    }

    /**
     * Get the discount percentage for this item.
     */
    public function getDiscountPercentageAttribute()
    {
        if ($this->discounted_price && $this->unit_price > 0) {
            return round((($this->unit_price - $this->discounted_price) / $this->unit_price) * 100);
        }

        return 0;
    }

    /**
     * Increment quantity.
     */
    public function incrementQuantity($amount = 1)
    {
        $this->quantity += $amount;
        $this->recalculateTotal();
        $this->save();

        return $this;
    }

    /**
     * Decrement quantity.
     */
    public function decrementQuantity($amount = 1)
    {
        $this->quantity = max(0, $this->quantity - $amount);

        if ($this->quantity === 0) {
            $this->delete();
        } else {
            $this->recalculateTotal();
            $this->save();
        }

        return $this;
    }

    /**
     * Update quantity.
     */
    public function updateQuantity($quantity)
    {
        $this->quantity = max(0, $quantity);

        if ($this->quantity === 0) {
            $this->delete();
        } else {
            $this->recalculateTotal();
            $this->save();
        }

        return $this;
    }

    /**
     * Check if product is in stock.
     */
    public function getIsInStockAttribute()
    {
        return $this->product && $this->product->quantity >= $this->quantity;
    }
}
