<?php

namespace Tests\Feature;

use App\Livewire\GlobalSearch;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_matches_limited_to_eight(): void
    {
        foreach (range(1, 10) as $i) {
            Stock::factory()->create(['ticker' => 'AB'.chr(64 + $i)]);
        }

        Livewire::test(GlobalSearch::class)
            ->set('query', 'ab')
            ->assertViewHas('results', fn ($results) => $results->count() === 8);
    }

    public function test_shows_empty_message(): void
    {
        Livewire::test(GlobalSearch::class)
            ->set('query', 'zzz')
            ->assertSee('No matching stocks');
    }

    public function test_empty_query_shows_nothing(): void
    {
        Stock::factory()->create();

        Livewire::test(GlobalSearch::class)->assertDontSee('No matching stocks');
    }
}
