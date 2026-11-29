<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\CustomerAccounts;
use App\Support\OneTimeCode;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Customer sign-up, sign-in and password reset for the storefront. The
 * browser stays signed in with Laravel's session cookie (Sanctum SPA auth).
 */
class AuthController extends Controller
{
    private const LOGIN_ATTEMPTS_PER_MINUTE = 5;

    public function __construct(
        private CustomerAccounts $accounts,
        private OneTimeCode $codes,
    ) {}

    /**
     * The signed-in customer, or null. Also gives the browser its XSRF-TOKEN cookie.
     */
    public function session(Request $request): JsonResponse
    {
        return $this->customerResponse($request->user());
    }

    /**
     * Step 1 of registration: checks the details, then texts a code to the number.
     */
    public function sendRegisterCode(RegisterRequest $request): JsonResponse
    {
        $this->codes->send('register', $request->validated('phone'), $request->ip());

        return response()->json(['resend_in' => OneTimeCode::RESEND_SECONDS]);
    }

    /**
     * Step 2 of registration: checks the code, creates the account and signs in.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->codes->verifyOrFail('register', $data['phone'], $data['code']);

        $user = $this->accounts->register($data);

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $this->customerResponse($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        $phone = Phone::normalize($credentials['phone']);
        $throttleKey = 'login:'.($phone ?? Str::lower($credentials['phone'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_ATTEMPTS_PER_MINUTE)) {
            throw ValidationException::withMessages([
                'phone' => 'Too many sign-in attempts. Please wait '.RateLimiter::availableIn($throttleKey).' seconds and try again.',
            ]);
        }

        if (! $phone || ! Auth::attempt(['phone' => $phone, 'password' => $credentials['password']], remember: true)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'phone' => 'The mobile number or password is incorrect.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return $this->customerResponse($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->customerResponse(null);
    }

    /**
     * Texts a password reset code. Answers the same way whether or not the
     * number has an account, so the form cannot be used to look up customers.
     */
    public function sendPasswordCode(Request $request): JsonResponse
    {
        $phone = $this->validPhone($request->validate([
            'phone' => ['required', 'string', 'max:30'],
        ])['phone']);

        if (User::where('phone', $phone)->exists()) {
            $this->codes->send('password', $phone, $request->ip());
        } else {
            $this->codes->recordRequest($phone, $request->ip());
        }

        return response()->json(['resend_in' => OneTimeCode::RESEND_SECONDS]);
    }

    /**
     * Sets a new password with the SMS code, then signs in.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $phone = $this->validPhone($data['phone']);

        $this->codes->verifyOrFail('password', $phone, $data['code']);

        $user = User::where('phone', $phone)->firstOrFail();

        // A new remember token signs out browsers that used the old password.
        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $this->customerResponse($user);
    }

    /**
     * @throws ValidationException When the number is not a Sri Lankan mobile number.
     */
    private function validPhone(string $input): string
    {
        return Phone::normalize($input) ?? throw ValidationException::withMessages([
            'phone' => 'Enter a valid Sri Lankan mobile number, for example 077 123 4567.',
        ]);
    }

    private function customerResponse(?User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'customer' => $user ? $this->accounts->present($user) : null,
        ], $status);
    }
}
