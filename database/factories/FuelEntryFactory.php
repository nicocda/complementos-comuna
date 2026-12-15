<?php

namespace Database\Factories;

use App\Enums\FuelProduct;
use App\Models\FuelEntry;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FuelEntry>
 */
class FuelEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'occurred_on' => today(),
            'unit_id' => Unit::factory(),
            'concept' => null,
            'product' => FuelProduct::Diesel,
            'liters' => fake()->numberBetween(10, 150),
            'source_unit_id' => null,
            'task' => 'Campo',
            'created_by' => User::factory(),
        ];
    }

    public function concept(string $concept): static
    {
        return $this->state(fn () => ['unit_id' => null, 'concept' => $concept]);
    }
}
