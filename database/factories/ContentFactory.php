<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ContentType;
use App\Models\Content;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Content>
 */
class ContentFactory extends Factory
{
    protected $model = Content::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(5);

        return [
            'type' => ContentType::News,
            'slug' => Str::slug($title),
            'title' => rtrim($title, '.'),
            'summary' => fake()->sentence(18),
            'body' => fake()->paragraphs(4, true),
            'status' => 'published',
            'published_at' => now()->subDays(fake()->numberBetween(0, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }

    public function type(ContentType $type): static
    {
        return $this->state(fn (array $attributes): array => ['type' => $type]);
    }
}
