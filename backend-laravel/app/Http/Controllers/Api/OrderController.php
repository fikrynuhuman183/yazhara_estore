<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\CustomerAccounts;
use App\Support\Orders;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Lunar\Models\ProductVariant;

class OrderController extends Controller
{
    public function __construct(private Orders $orders) {}

    /**
     * Places a cash on delivery order for the signed-in customer.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cart' => ['required', 'array', 'min:1', 'max:100'],
            'cart.*.variant_id' => ['required', 'integer', 'distinct', Rule::exists(ProductVariant::class, 'id')],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            ...Arr::only(CustomerAccounts::profileRules(), ['name', 'address_line_1', 'address_line_2', 'city', 'district']),
            'postcode' => ['required', 'string', 'regex:/^\d{5}$/'],
        ], [
            'postcode.regex' => 'Enter the 5-digit postal code.',
        ]);

        $order = $this->orders->placeCashOnDelivery(
            $request->user(),
            $data['cart'],
            Arr::except($data, 'cart'),
        );

        return response()->json($this->orders->present($order), 201);
    }
}
