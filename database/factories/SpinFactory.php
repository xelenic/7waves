<?php

namespace Database\Factories;

use App\Models\Entry;
use App\Models\Spin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Spin>
 */
class SpinFactory extends Factory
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
            'prize' => 'Free dessert',
        ];
    }

    /**
     * Indicate that the guest landed on a slice without a prize.
     */
    public function withoutPrize(): static
    {
        return $this->state(fn (): array => ['prize' => null]);
    }
}
