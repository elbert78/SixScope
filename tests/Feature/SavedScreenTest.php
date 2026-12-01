<?php

namespace Tests\Feature;

use App\Livewire\Screener;
use App\Models\SavedScreen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SavedScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_for_guests(): void
    {
        Livewire::test(Screener::class)->assertDontSee('Save screen')->assertDontSee('My screens');
        Livewire::test(Screener::class)->set('saveName', 'x')->call('saveScreen')->assertForbidden();
    }

    public function test_save_screen(): void
    {
        $user = User::factory()->create();
        Livewire::actingAs($user)->test(Screener::class)
            ->assertSee('My screens')
            ->set('filters.pe_max', '15')->set('filters.market_cap_min', '10')->call('sort', 'market_cap')
            ->set('saveName', 'Value')->call('saveScreen')->assertHasNoErrors();

        $screen = $user->savedScreens()->firstWhere('name', 'Value');
        $this->assertEquals(['pe_max' => 15, 'market_cap_min' => 10], $screen->filters);
        $this->assertSame('market_cap', $screen->sort_by);
    }

    public function test_name_validation(): void
    {
        Livewire::actingAs(User::factory()->create())->test(Screener::class)
            ->call('saveScreen')->assertHasErrors(['saveName' => 'required'])
            ->set('saveName', str_repeat('a', 61))->call('saveScreen')->assertHasErrors(['saveName' => 'max']);
    }

    public function test_duplicate_name_asks_then_updates(): void
    {
        $user = User::factory()->create();
        SavedScreen::factory()->for($user)->create(['name' => 'Mine', 'filters' => ['pe_max' => 5]]);

        $c = Livewire::actingAs($user)->test(Screener::class)
            ->set('filters.pe_max', '8')->set('saveName', 'Mine')->call('saveScreen')
            ->assertSet('confirmingOverwrite', true);
        $this->assertEquals(['pe_max' => 5], $user->savedScreens()->first()->filters);

        $c->call('saveScreen')->assertSet('confirmingOverwrite', false);
        $this->assertEquals(['pe_max' => 8], $user->savedScreens()->first()->filters);
        $this->assertSame(1, $user->savedScreens()->count());
    }

    public function test_load_and_delete(): void
    {
        $user = User::factory()->create();
        $screen = SavedScreen::factory()->for($user)->create(['filters' => ['pe_max' => 15], 'sort_by' => 'pe_ratio', 'sort_direction' => 'desc']);

        Livewire::actingAs($user)->test(Screener::class)
            ->call('loadScreen', $screen->id)
            ->assertSet('filters.pe_max', 15)->assertSet('sortBy', 'pe_ratio')->assertSet('sortDirection', 'desc')
            ->call('deleteScreen', $screen->id);

        $this->assertModelMissing($screen);
    }

    public function test_cannot_load_or_delete_others_screens(): void
    {
        $other = SavedScreen::factory()->create();

        $intruder = User::factory()->create();
        Livewire::actingAs($intruder)->test(Screener::class)->call('loadScreen', $other->id)->assertForbidden();
        Livewire::actingAs($intruder)->test(Screener::class)->call('deleteScreen', $other->id)->assertForbidden();

        $this->assertModelExists($other);
    }
}
