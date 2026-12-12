<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'medical_record_number' => 'RM-'.Str::upper(fake()->unique()->bothify('######')),
            'full_name' => fake('id_ID')->name(),
            'birth_date' => fake()->date(),
            'gender' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'phone' => fake()->numerify('08##########'),
            'address' => fake('id_ID')->address(),
        ];
    }
}
