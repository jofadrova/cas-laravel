<?php

namespace Database\Factories\Correspondencia;

use App\Correspondencia\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Institution> */
class InstitutionFactory extends Factory
{
    protected $model = Institution::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'full_acronym' => Str::upper(fake()->lexify('?????')),
            'route_code' => Str::upper(fake()->unique()->lexify('???')),
            'address' => fake()->address(),
            'phones' => fake()->phoneNumber(),
            'active' => true,
        ];
    }
}
