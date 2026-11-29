<?php

namespace App\Http\Requests;

use App\Support\CustomerAccounts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Name, email and address changes from the account page.
 */
class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return CustomerAccounts::profileRules($this->user());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'An account with this email already exists.',
            'district.in' => 'Choose your district from the list.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = trim((string) $this->input('email'));

        $this->merge([
            'email' => $email === '' ? null : strtolower($email),
            'name' => trim((string) $this->input('name')),
        ]);
    }
}
