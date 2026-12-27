<?php

namespace Database\Factories;

use App\Models\Bureau;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        $gender = fake()->randomElement(['male', 'female']);
        $dob = fake()->dateTimeBetween($gender === 'male' ? '-36 years' : '-33 years', $gender === 'male' ? '-24 years' : '-22 years');

        return [
            'bureau_id' => Bureau::factory(),
            'client_code' => 'CL-'.strtoupper(Str::random(6)),
            'full_name' => $gender === 'male' ? fake()->name('male') : fake()->name('female'),
            'gender' => $gender,
            'date_of_birth' => $dob->format('Y-m-d'),
            'height_cm' => $gender === 'male' ? fake()->numberBetween(165, 188) : fake()->numberBetween(150, 173),
            'weight_kg' => $gender === 'male' ? fake()->numberBetween(60, 88) : fake()->numberBetween(46, 70),
            'marital_status' => 'never_married',
            'religion' => fake()->randomElement(['Hindu', 'Jain', 'Sikh', 'Christian']),
            'caste' => fake()->randomElement(['Brahmin', 'Maratha', 'Patel', 'Agarwal', 'Kayastha']),
            'sub_caste' => fake()->randomElement(['Deshastha', 'Kokanastha', '96 Kuli', 'Kadva', 'Leva']),
            'gotra' => fake()->randomElement(['Kashyap', 'Bharadwaj', 'Vashishtha', 'Atri']),
            'manglik_status' => fake()->randomElement(['non_manglik', 'non_manglik', 'manglik', 'anshik_manglik']),
            'rashi' => fake()->randomElement(['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Singh', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen']),
            'nakshatra' => fake()->randomElement(['Ashwini', 'Rohini', 'Mrigashira', 'Pushya', 'Swati', 'Shravana']),
            'mobile' => '+91'.fake()->numerify('9#########'),
            'email' => fake()->unique()->safeEmail(),
            'state' => fake()->randomElement(['Maharashtra', 'Gujarat', 'Karnataka']),
            'district' => fake()->randomElement(['Pune', 'Mumbai', 'Nashik', 'Ahmedabad', 'Surat']),
            'taluka' => fake()->city(),
            'village' => fake()->streetName(),
            'status' => 'active',
        ];
    }
}
