<?php

namespace Database\Factories;

use App\Models\Entry;
use App\Models\Winner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Winner>
 */
class WinnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entry_id' => Entry::factory(),
            'place' => 1,
        ];
    }

    /**
     * Indicate that the winner could not claim the prize.
     */
    public function disqualified(): static
    {
        return $this->state(fn (): array => ['disqualified_at' => now()]);
    }
}
