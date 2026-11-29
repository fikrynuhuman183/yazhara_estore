<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Lunar\Models\Product;

class ComboItem extends Model
{
    protected $fillable = ['product_id', 'name', 'brand', 'description', 'accords', 'rank'];

    protected function casts(): array
    {
        return [
            'accords' => 'array',
            'rank' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
