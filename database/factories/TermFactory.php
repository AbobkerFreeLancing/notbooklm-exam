<?php

namespace Database\Factories;

use App\Models\Module;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Term>
 */
class TermFactory extends Factory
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
            'english_term' => 'Concurrency Control',
            'arabic_translation' => 'التحكم في التزامن',
            'explanation' => 'آلية لتنسيق تنفيذ المعاملات المتزامنة ومنع تضارب البيانات.',
            'phonetic' => 'kən-ˈkər-ən-sē kən-ˈtrōl',
            'audio_url' => $this->faker->url().'/term.mp3',
            'context_example' => 'Concurrency control prevents lost updates in concurrent transactions.',
        ];
    }
}
