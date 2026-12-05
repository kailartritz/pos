<?php

use App\Livewire\Dashboard\RestaurantsGrid;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a guest cannot use the dashboard restaurants grid', function () {
    Livewire::test(RestaurantsGrid::class)->assertForbidden();
});

test('the grid lists only the signed-in user\'s restaurants, by name, and can be searched', function () {
    $owner = User::factory()->create();
    Restaurant::factory()->approved()->create(['created_by_id' => $owner->id, 'name' => 'Zulu Grill', 'city' => 'Dallas']);
    Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => 'Alpha Diner', 'city' => 'Austin']);
    Restaurant::factory()->create(['name' => 'Other Owner Cafe']);

    Livewire::actingAs($owner)
        ->test(RestaurantsGrid::class)
        ->assertSeeInOrder(['Alpha Diner', 'Zulu Grill'])
        ->assertDontSee('Other Owner Cafe')
        ->set('filterInputs', ['city' => 'aus'])
        ->call('applyFilters')
        ->assertSee('Alpha Diner')
        ->assertDontSee('Zulu Grill');
});

test('the grid toolbar links to creating a restaurant, which cannot be run as an action', function () {
    $owner = User::factory()->create();
    Restaurant::factory()->create(['created_by_id' => $owner->id]);

    Livewire::actingAs($owner)
        ->test(RestaurantsGrid::class)
        ->assertSeeHtml('href="'.route('restaurants.create').'"')
        ->call('runAction', 'create')
        ->assertNotFound();
});
