<?php

namespace Database\Factories;

use App\Enums\OccasionKind;
use App\Models\Occasion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Occasion>
 */
class OccasionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'name' => fake()->unique()->words(2, true),
            'country' => null,
            'kind' => OccasionKind::FixedDate,
            'month' => 12,
            'day' => 17,
            'show_days_before' => 14,
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()->subDay()]);
    }

    public function on(int $month, int $day): static
    {
        return $this->state(['kind' => OccasionKind::FixedDate, 'month' => $month, 'day' => $day, 'starts_on' => null]);
    }

    public function movable(string $startsOn): static
    {
        return $this->state(['kind' => OccasionKind::Movable, 'month' => null, 'day' => null, 'starts_on' => $startsOn]);
    }
}
