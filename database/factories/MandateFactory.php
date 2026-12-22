<?php

namespace Database\Factories;

use App\Enums\GoverningBody;
use App\Models\Mandate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mandate>
 */
class MandateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'governing_body' => GoverningBody::BOARD,
            'position' => fake()->jobTitle(),
            'bio' => fake()->sentence(),
        ];
    }

    public function council(): static
    {
        return $this->state(fn (array $attributes) => [
            'governing_body' => GoverningBody::COUNCIL,
            'bio' => null,
        ]);
    }
}
