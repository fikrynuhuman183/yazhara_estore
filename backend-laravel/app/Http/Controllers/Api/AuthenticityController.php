<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\AuthenticityCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthenticityController extends Controller
{
    public function __construct(private AuthenticityCodes $codes) {}

    /**
     * Checks a product's serial number and counts the check.
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        return response()->json($this->codes->check($data['code']));
    }
}
