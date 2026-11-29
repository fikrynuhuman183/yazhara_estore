<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Lunar\Models\Address;
use Lunar\Models\Country;
use Lunar\Models\Customer;
use Lunar\Models\CustomerGroup;

/**
 * Storefront customer accounts. Each account is a User (mobile number and
 * password, used to sign in) linked to a Lunar Customer, which the admin
 * shows under Customers, with the delivery address as its default address.
 *
 * Billing details collected at checkout later (postcode and so on) go in
 * further Lunar addresses on the same customer.
 */
class CustomerAccounts
{
    public const DISTRICTS = [
        'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo',
        'Galle', 'Gampaha', 'Hambantota', 'Jaffna', 'Kalutara',
        'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar',
        'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya',
        'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya',
    ];

    /**
     * Name, email and address rules, shared by registration and account edits.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function profileRules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignore)],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', Rule::in(self::DISTRICTS)],
        ];
    }

    /**
     * Creates the account for a mobile number already verified by SMS.
     *
     * @param  array{name: string, phone: string, email?: ?string, password: string, address_line_1: string, address_line_2?: ?string, city: string, district: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
            ]);
            $user->forceFill(['phone_verified_at' => now()])->save();

            $customer = Customer::create(self::splitName($data['name']));
            $customer->users()->attach($user);

            if ($group = CustomerGroup::getDefault()) {
                $customer->customerGroups()->attach($group);
            }

            Address::create([
                ...$this->addressFields($user, $data),
                'customer_id' => $customer->id,
                'country_id' => Country::where('iso2', 'LK')->value('id'),
                'shipping_default' => true,
                'billing_default' => true,
            ]);

            return $user;
        });
    }

    /**
     * Updates name, email and address. The mobile number cannot be changed here.
     *
     * @param  array{name: string, email?: ?string, address_line_1: string, address_line_2?: ?string, city: string, district: string}  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
            ]);

            $customer = $user->latestCustomer();

            if ($customer) {
                $customer->update(self::splitName($data['name']));

                $this->defaultAddress($customer)?->update($this->addressFields($user, $data));
            }

            return $user;
        });
    }

    /**
     * The account as the storefront sees it.
     *
     * @return array{name: string, phone: ?string, email: ?string, address: ?array{line_1: string, line_2: ?string, city: string, district: ?string}}
     */
    public function present(User $user): array
    {
        $customer = $user->latestCustomer();
        $address = $customer ? $this->defaultAddress($customer) : null;

        return [
            'name' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'address' => $address ? [
                'line_1' => $address->line_one,
                'line_2' => $address->line_two,
                'city' => $address->city,
                'district' => $address->state,
            ] : null,
            // The checkout shows the lower delivery charge on a first order.
            'first_order' => DeliveryCharge::isFirstOrder($user),
        ];
    }

    private function defaultAddress(Customer $customer): ?Address
    {
        return $customer->addresses()
            ->orderByDesc('shipping_default')
            ->oldest('id')
            ->first();
    }

    /**
     * Lunar keeps first and last names apart; the first word is the first name.
     *
     * @return array{first_name: string, last_name: string}
     */
    public static function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);

        return [
            'first_name' => $parts[0],
            'last_name' => $parts[1] ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function addressFields(User $user, array $data): array
    {
        return [
            ...self::splitName($data['name']),
            'line_one' => $data['address_line_1'],
            'line_two' => $data['address_line_2'] ?? null,
            'city' => $data['city'],
            'state' => $data['district'],
            'contact_phone' => $user->phone,
            'contact_email' => $data['email'] ?? null,
        ];
    }
}
