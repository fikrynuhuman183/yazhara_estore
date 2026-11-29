<?php

namespace App\Http\Requests;

use App\Support\CustomerAccounts;
use App\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Registration details. Checked twice: before the SMS code is sent
 * (auth.register.code) and again, with the code, when the account is
 * created (auth.register).
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...CustomerAccounts::profileRules(),
            'phone' => ['required', 'string', 'regex:/^\+947[0-8]\d{7}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
            'code' => [Rule::requiredIf($this->routeIs('auth.register')), 'nullable', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid Sri Lankan mobile number, for example 077 123 4567.',
            'phone.unique' => 'An account with this mobile number already exists. Please sign in.',
            'email.unique' => 'An account with this email already exists.',
            'district.in' => 'Choose your district from the list.',
            'terms.accepted' => 'Please agree to the Terms & Conditions and Privacy Policy.',
            'code.required' => 'Enter the 6-digit code we sent you by SMS.',
            'code.digits' => 'The code has 6 digits.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));

        $this->merge([
            'phone' => Phone::normalize($this->input('phone')) ?? $this->input('phone'),
            'email' => $email === '' ? null : strtolower($email),
            'name' => trim((string) $this->input('name')),
        ]);
    }
}
