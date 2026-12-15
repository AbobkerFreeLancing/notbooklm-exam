<?php

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'title' => $this->faker->words(3, true),
            'title_ar' => 'الدرس الأول',
            'order_index' => $this->faker->numberBetween(1, 20),
            'xp_reward' => 10,
            'is_published' => true,
        ];
    }
}
