<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Chapter;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chapter>
 */
class ChapterFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999);

        return [
            'work_id' => Work::factory(),
            'slug' => "capitulo-{$number}",
            'number' => (string) $number,
            'title' => "Capítulo {$number}",
            'position' => $number,
            'review_status' => ReviewStatus::Draft,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['review_status' => ReviewStatus::Pending, 'submitted_at' => now()]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'review_status' => ReviewStatus::Approved,
            'reviewed_at' => now()->subDay(),
            'published_at' => now()->subDay(),
        ]);
    }
}
