<?php

namespace Database\Factories\Correspondencia;

use App\Correspondencia\Models\Institution;
use App\Correspondencia\Models\Office;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Office> */
class OfficeFactory extends Factory
{
    protected $model = Office::class;

    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory(),
            'parent_id' => null,
            'name' => fake()->unique()->words(3, true),
            'acronym' => Str::upper(fake()->lexify('????')),
            'document_code' => Str::upper(fake()->unique()->lexify('????')),
            'sort_order' => 0,
            'active' => true,
            'root_guard' => 1,
        ];
    }
}
