<?php

namespace Database\Factories;

use App\Models\Entry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * @extends Factory<Entry>
 */
class EntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => Str::random(40),
            'name' => fake()->name(),
            'whatsapp' => '947'.fake()->unique()->numerify('########'),
            'bill_number' => fake()->unique()->numerify('SW-######'),
        ];
    }

    /**
     * Indicate that the guest took a photo at the kiosk.
     */
    public function withPhoto(): static
    {
        return $this->state(fn (): array => [
            'photo_path' => UploadedFile::fake()->image('photo.jpg', 108, 135)->store('photos'),
        ]);
    }
}
