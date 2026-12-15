<?php

namespace Database\Factories;

use App\Models\NewsItem;
use App\Services\News\UrlNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsItem>
 */
class NewsItemFactory extends Factory
{
    public function definition(): array
    {
        $url = fake()->unique()->url();

        return [
            'source' => fake()->randomElement(array_keys((array) config('news.feeds'))),
            'headline' => fake()->sentence(8),
            'snippet' => fake()->sentence(16),
            'url' => $url,
            'url_hash' => UrlNormalizer::hash(UrlNormalizer::normalize($url)),
            'published_at' => now()->subMinutes(fake()->numberBetween(1, 600)),
            'is_listing_event' => false,
        ];
    }

    public function listingEvent(): static
    {
        return $this->state(['is_listing_event' => true]);
    }

    public function publishedAt(\DateTimeInterface|string $at): static
    {
        return $this->state(['published_at' => $at]);
    }

    public function fromSource(string $key): static
    {
        return $this->state(['source' => $key]);
    }
}
