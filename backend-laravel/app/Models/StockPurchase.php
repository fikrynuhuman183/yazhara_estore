<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Lunar\Models\ProductVariant;

/**
 * Bottles bought for one product size. Adding a purchase adds its quantity to
 * stock and makes its cost the size's purchase price; deleting it takes the
 * quantity back off. Purchases are not edited: delete and add again instead.
 */
class StockPurchase extends Model
{
    protected $fillable = [
        'product_variant_id',
        'quantity',
        'unit_cost',
        'purchased_on',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_cost' => 'decimal:2',
            'purchased_on' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (StockPurchase $purchase) {
            $purchase->variant()->increment('stock', $purchase->quantity);
            $purchase->refreshPurchasePrice();
        });

        static::deleted(function (StockPurchase $purchase) {
            $purchase->variant()->decrement('stock', $purchase->quantity);
            $purchase->refreshPurchasePrice();
        });
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** The size's purchase price becomes the cost of its latest remaining purchase. */
    private function refreshPurchasePrice(): void
    {
        $latest = self::where('product_variant_id', $this->product_variant_id)
            ->latest('purchased_on')
            ->latest('id')
            ->first();

        if ($latest) {
            ProductVariant::whereKey($this->product_variant_id)->update(['purchase_price' => $latest->unit_cost]);
        }
    }
}
