<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Lunar\Models\Product;

class FragranceProfile extends Model
{
    public const GENDERS = [
        'men' => 'Men',
        'women' => 'Women',
        'unisex' => 'Unisex',
    ];

    protected $fillable = [
        'product_id',
        'brand',
        'concentration',
        'gender',
        'edition',
        'accords',
        'top_notes',
        'heart_notes',
        'base_notes',
        'longevity',
        'projection',
        'seasons',
        'occasions',
        'caution',
        'batch_number',
        'period_after_opening_months',
    ];

    protected function casts(): array
    {
        return [
            'accords' => 'array',
            'top_notes' => 'array',
            'heart_notes' => 'array',
            'base_notes' => 'array',
            'seasons' => 'array',
            'occasions' => 'array',
            'caution' => 'array',
            'period_after_opening_months' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
