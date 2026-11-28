<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Enums\WorkLicensing;
use App\Enums\WorkStatus;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Work>
 */
class WorkFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(rtrim(fake()->unique()->sentence(3), '.'));

        return [
            'slug' => Str::slug($title),
            'title' => $title,
            'synopsis' => fake()->paragraph(),
            'status' => WorkStatus::Ongoing,
            'review_status' => ReviewStatus::Draft,
        ];
    }

    /** Aprovada pela curadoria e já publicada. */
    public function published(): static
    {
        return $this->state(fn () => [
            'review_status' => ReviewStatus::Approved,
            'reviewed_at' => now()->subDay(),
            'published_at' => now()->subDay(),
            'licensing' => WorkLicensing::Independent,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['review_status' => ReviewStatus::Pending, 'submitted_at' => now()]);
    }
}
