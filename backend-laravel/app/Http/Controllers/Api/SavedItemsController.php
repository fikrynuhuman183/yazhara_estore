<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\SavedItems;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lunar\Models\ProductVariant;

/**
 * The signed-in customer's cart and favourites. The storefront sends the
 * whole list each time it changes.
 */
class SavedItemsController extends Controller
{
    private const MAX_ITEMS = 100;

    public function __construct(private SavedItems $saved) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->saved->present($request->user()));
    }

    public function updateCart(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cart' => ['present', 'array', 'max:'.self::MAX_ITEMS],
            'cart.*.variant_id' => ['required', 'integer', Rule::exists(ProductVariant::class, 'id')],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $this->saved->replaceCart($request->user(), $data['cart']);

        return response()->json($this->saved->present($request->user()));
    }

    public function updateWishlist(Request $request): JsonResponse
    {
        $data = $request->validate([
            'wishlist' => ['present', 'array', 'max:'.self::MAX_ITEMS],
            'wishlist.*' => ['required', 'string', 'max:255'],
        ]);

        $this->saved->replaceWishlist($request->user(), $data['wishlist']);

        return response()->json($this->saved->present($request->user()));
    }
}
