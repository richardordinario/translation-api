<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => sprintf(
                '%s.%s.%s',
                fake()->randomElement(['auth', 'checkout', 'landing', 'dashboard']),
                fake()->lexify('section???'),
                fake()->unique()->slug(2, '.')
            ),
        ];
    }
}
