<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountRequest;
use App\Support\CustomerAccounts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's own details, for the storefront account page.
 */
class AccountController extends Controller
{
    public function __construct(private CustomerAccounts $accounts) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json(['customer' => $this->accounts->present($request->user())]);
    }

    public function update(UpdateAccountRequest $request): JsonResponse
    {
        $user = $this->accounts->update($request->user(), $request->validated());

        return response()->json(['customer' => $this->accounts->present($user)]);
    }
}
