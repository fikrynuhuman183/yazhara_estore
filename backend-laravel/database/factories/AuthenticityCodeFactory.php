<?php

namespace Database\Factories;

use App\Models\AuthenticityCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuthenticityCode>
 */
class AuthenticityCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('E##########'),
            'batch' => 'test',
        ];
    }
}
