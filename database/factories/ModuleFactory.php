<?php

namespace Database\Factories;

use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $this->faker->words(3, true),
            'title_ar' => 'بنية قواعد البيانات',
            'description' => $this->faker->sentence(),
            'order_index' => $this->faker->numberBetween(1, 20),
            'is_published' => true,
        ];
    }
}
