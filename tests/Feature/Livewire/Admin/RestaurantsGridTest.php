<?php

use App\Livewire\Admin\RestaurantsGrid;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a normal user cannot use the restaurants grid', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(RestaurantsGrid::class)
        ->assertForbidden();
});

test('the grid lists pending restaurants first, then by name', function () {
    Restaurant::factory()->approved()->create(['name' => 'Alpha Approved']);
    Restaurant::factory()->create(['name' => 'Zulu Pending']);
    Restaurant::factory()->create(['name' => 'Bravo Pending']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeInOrder(['Bravo Pending', 'Zulu Pending', 'Alpha Approved']);
});

test('searching applies every filter typed into the search popup', function () {
    Restaurant::factory()->create(['name' => 'Pending Place', 'city' => 'Austin', 'state' => 'TX']);
    Restaurant::factory()->approved()->create(['name' => 'Approved Place', 'city' => 'Dallas', 'state' => 'TX']);
    Restaurant::factory()->create(['name' => 'Ohio Place', 'city' => 'Austin', 'state' => 'OH']);

    $grid = Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class);

    $grid->set('filterInputs', ['name' => 'place', 'city' => 'aus', 'state' => 'TX', 'status' => 'P'])
        ->call('applyFilters')
        ->assertSet('filterValues', ['name' => 'place', 'city' => 'aus', 'state' => 'TX', 'status' => 'P'])
        ->assertSee('Pending Place')
        ->assertDontSee('Approved Place')
        ->assertDontSee('Ohio Place');

    $grid->call('clearFilters')
        ->assertSet('filterValues', [])
        ->assertSee(['Pending Place', 'Approved Place', 'Ohio Place']);
});

test('filters in the url are applied when the page opens', function () {
    Restaurant::factory()->create(['name' => 'Pending Place']);
    Restaurant::factory()->approved()->create(['name' => 'Approved Place']);

    Livewire::withQueryParams(['filter' => ['status' => 'A']])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('Approved Place')
        ->assertDontSee('Pending Place')
        ->assertViewHas('hasActiveFilters', true);
});

test('filter values the filter does not offer are ignored', function () {
    Restaurant::factory()->create(['name' => 'Pending Place']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('filterInputs', ['status' => 'X', 'state' => ['TX'], 'created_by_id' => 'anything'])
        ->call('applyFilters')
        ->assertSet('filterValues', [])
        ->assertSee('Pending Place')
        ->assertViewHas('hasActiveFilters', false);
});

test('sorting by a column flips direction when chosen again', function () {
    Restaurant::factory()->create(['name' => 'Bravo']);
    Restaurant::factory()->approved()->create(['name' => 'Alpha']);
    Restaurant::factory()->create(['name' => 'Charlie']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('sortBy', 'name')
        ->assertSet('sort', 'name')
        ->assertSet('direction', 'asc')
        ->assertSeeInOrder(['Alpha', 'Bravo', 'Charlie'])
        ->call('sortBy', 'name')
        ->assertSet('direction', 'desc')
        ->assertSeeInOrder(['Charlie', 'Bravo', 'Alpha']);
});

test('a sort that is not a sortable column is ignored', function (string $sort) {
    Restaurant::factory()->approved()->create(['name' => 'Alpha Approved']);
    Restaurant::factory()->create(['name' => 'Zulu Pending']);

    Livewire::withQueryParams(['sort' => $sort, 'direction' => 'desc; drop table restaurants'])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertOk()
        ->assertSeeInOrder(['Zulu Pending', 'Alpha Approved']);
})->with([
    'a column with no sort' => 'created_by',
    'an unknown column' => 'password',
    'sql' => 'name; drop table restaurants',
]);

test('the grid shows 25 restaurants per page', function () {
    Restaurant::factory()->count(26)->sequence(fn ($sequence) => ['name' => sprintf('Place %02d', $sequence->index + 1)])->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee(['Place 25', 'Showing 1–25 of 26', 'Page 1 of 2'])
        ->assertDontSee('Place 26')
        ->call('nextPage')
        ->assertSee('Place 26')
        ->assertDontSee('Place 25');
});

test('the grid warns how many restaurants are waiting for approval', function () {
    Restaurant::factory()->count(2)->create();
    Restaurant::factory()->approved()->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('2 restaurants are waiting for approval.');
});

test('the grid says when no restaurants match', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('No restaurants match your search.')
        ->assertDontSee('waiting for approval');
});

test('restaurant and owner names are escaped', function () {
    $owner = User::factory()->create(['first_name' => '<b>Owner</b>']);
    Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => "<script>alert('x')</script>"]);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeHtml('&lt;script&gt;')
        ->assertDontSeeHtml("<script>alert('x')</script>")
        ->assertSeeHtml('&lt;b&gt;Owner&lt;/b&gt;')
        ->assertDontSeeHtml('<b>Owner</b>');
});

test('each row has a checkbox for the approval form and a link to edit the restaurant', function () {
    $restaurant = Restaurant::factory()->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeHtml('value="'.$restaurant->id.'"')
        ->assertSeeHtml('form="restaurant-approval-form"')
        ->assertSee(route('admin.restaurants.edit', $restaurant));
});
