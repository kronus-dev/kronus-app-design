<?php

namespace Database\Factories;

use App\Enums\MaterialUnit;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialRequestItem>
 */
class MaterialRequestItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'material_request_id' => MaterialRequest::factory(),
            'position' => 1,
            'description' => fake()->randomElement([
                'Cimento Portland CEM II 32,5',
                'Areia lavada 0/4',
                'Tubo PVC Ø110',
                'Varão A500 Ø12',
                'Bloco térmico 30x20x25',
            ]),
            'quantity' => fake()->numberBetween(1, 500),
            'unit' => fake()->randomElement(MaterialUnit::cases()),
            'photo_path' => null,
            'notes' => null,
        ];
    }
}
