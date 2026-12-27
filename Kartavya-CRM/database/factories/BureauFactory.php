<?php

namespace Database\Factories;

use App\Models\Bureau;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bureau>
 */
class BureauFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Matrimony';
        $code = strtoupper(Str::random(4)).random_int(10, 99);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.strtolower(Str::random(4)),
            'code' => $code,
            'email' => fake()->unique()->companyEmail(),
            'phone' => '+91'.fake()->numerify('9#########'),
            'city' => fake()->city(),
            'state' => 'Maharashtra',
            'country' => 'India',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'status' => 'active',
        ];
    }
}
